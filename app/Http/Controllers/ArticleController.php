<?php

namespace App\Http\Controllers;

use App\Events\ArticleCreated;
use App\Jobs\VeryLongJob;
use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use App\Notifications\Unread;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class ArticleController extends Controller
{
    /** Сколько статей показываем на одной странице списка новостей. */
    private const PER_PAGE = 5;

    /** Время жизни кэша списка новостей (ЛР13). */
    private const INDEX_CACHE_TTL_MINUTES = 10;

    public function index()
    {
        /*
         * ЛР13: кэшируем каждую страницу пагинации отдельно.
         * Ключ содержит номер страницы, иначе вторая страница отдавала бы
         * данные первой. withCount — счётчик комментариев без лишнего запроса.
         *
         * В кэш кладём ТОЛЬКО массивы: в Laravel 13 cache.serializable_classes
         * по умолчанию false, и сохранённые Eloquent-модели/Paginator при
         * повторном чтении превращаются в __PHP_Incomplete_Class.
         */
        $page = max(1, (int) request()->query('page', 1));

        $payload = Cache::remember(
            $this->indexCacheKey($page),
            now()->addMinutes(self::INDEX_CACHE_TTL_MINUTES),
            function () use ($page) {
                $paginator = Article::withCount([
                    'comments as comments_count' => fn ($q) => $q->moderated(),
                ])->latest()->paginate(self::PER_PAGE, ['*'], 'page', $page);

                return [
                    'items' => $paginator->getCollection()
                        ->map(fn (Article $item) => Arr::only($item->getAttributes(), [
                            'id', 'title', 'content', 'image', 'created_at', 'updated_at',
                        ]) + ['comments_count' => $item->comments_count])
                        ->all(),
                    'total' => $paginator->total(),
                    'per_page' => $paginator->perPage(),
                    'current_page' => $paginator->currentPage(),
                ];
            },
        );

        $articles = new LengthAwarePaginator(
            Article::hydrate($payload['items']),
            $payload['total'],
            $payload['per_page'],
            $payload['current_page'],
            ['path' => request()->url()],
        );

        $articles->withQueryString();

        return view('news.index', compact('articles'));
    }

    public function create()
    {
        $this->authorize('create', Article::class);

        return view('news.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Article::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'image' => ['nullable', 'string', 'url', 'max:255'],
        ]);

        $article = Article::create($validated);

        /* ЛР10: отправку почты модераторам выносим в очередь. */
        VeryLongJob::dispatch($article->id);

        /*
         * ЛР11: публикуем событие для онлайн-уведомлений (Pusher + Echo).
         * Если ключи Pusher не заданы (в .env осталась заглушка), событие
         * отправлять бессмысленно — оно упадёт в failed_jobs. Проверяем
         * это здесь, а не даём воркеру сыпать ошибками во время демонстрации.
         */
        if ($this->broadcastingConfigured()) {
            event(new ArticleCreated($article));
        } else {
            Log::warning('Событие ArticleCreated не отправлено: не заданы ключи PUSHER_APP_ID/KEY/SECRET. Проверьте .env и выполните make config-clear.');
        }

        /*
         * ЛР12: уведомляем только читателей — зарегистрированных пользователей,
         * которые сейчас НЕ аутентифицированы в этой сессии. Автор статьи
         * (текущий пользователь) уведомление о собственной новости не получает.
         */
        $readers = User::whereKeyNot(Auth::id())->get();

        if ($readers->isNotEmpty()) {
            Notification::send($readers, new Unread($article));
        }

        /*
         * ЛР13: новая статья меняет главную страницу и все страницы пагинации,
         * поэтому удаляем из кэша весь список, а не только первую страницу.
         */
        $this->forgetNewsIndex();

        return redirect()->route('news.show', $article)
            ->with('success', 'Новость успешно добавлена.');
    }

    public function show(Article $article)
    {
        /*
         * ЛР13: страница статьи вместе с комментариями кэшируется навсегда
         * (rememberForever). Кэш сбрасывается при изменении/удалении статьи,
         * а также при изменении её комментариев (см. CommentController).
         *
         * Кэшируем массивы, а не Eloquent-модели: database-хранилище Laravel 13
         * не восстанавливает объекты (serializable_classes => false).
         */
        $payload = Cache::rememberForever(
            $this->showCacheKey($article->id),
            function () use ($article) {
                $fresh = $article->fresh() ?? $article;

                return [
                    'article' => Arr::only($fresh->getAttributes(), [
                        'id', 'title', 'content', 'image', 'created_at', 'updated_at',
                    ]),
                    'comments' => $article->comments()
                        ->moderated()
                        ->latest()
                        ->get()
                        ->map(fn (Comment $comment) => Arr::only($comment->getAttributes(), [
                            'id', 'article_id', 'user_id', 'author', 'content',
                            'is_moderated', 'created_at', 'updated_at',
                        ]))
                        ->all(),
                ];
            },
        );

        $cachedArticle = Article::hydrate([$payload['article']])->first();
        $comments = Comment::hydrate($payload['comments']);

        return view('news.show', ['article' => $cachedArticle, 'comments' => $comments]);
    }

    public function edit(Article $article)
    {
        $this->authorize('update', $article);

        return view('news.edit', compact('article'));
    }

    public function update(Request $request, Article $article)
    {
        $this->authorize('update', $article);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'image' => ['nullable', 'string', 'url', 'max:255'],
        ]);

        $article->update($validated);

        /* ЛР13: после правки статьи чистим весь кэш (главная + просмотр). */
        Cache::flush();

        return redirect()->route('news.show', $article)
            ->with('success', 'Новость успешно обновлена.');
    }

    public function destroy(Article $article)
    {
        $this->authorize('delete', $article);
        
        if ($this->broadcastingConfigured()) {
            event(new ArticleCreated($article, true));
        } else {
            Log::warning('Событие ArticleCreated не отправлено: не заданы ключи PUSHER_APP_ID/KEY/SECRET. Проверьте .env и выполните make config-clear.');
        }

        $article->delete();

        /* ЛР13: удалённая статья не должна оставаться в кэше. */
        Cache::flush();

        return redirect()->route('news')
            ->with('success', 'Новость удалена.');
    }

    /** Ключ кэша списка новостей для конкретной страницы пагинации. */
    private function indexCacheKey(int $page): string
    {
        return 'news.index.page.'.$page;
    }

    /** Ключ кэша страницы просмотра статьи. */
    private function showCacheKey(int $articleId): string
    {
        return 'news.show.'.$articleId;
    }

    /**
     * ЛР13: удаляет кэш главной страницы, включая все страницы пагинации.
     * Количество страниц пересчитываем после сохранения статьи.
     */
    private function forgetNewsIndex(): void
    {
        $pages = max(1, (int) ceil(Article::count() / self::PER_PAGE));

        for ($page = 1; $page <= $pages; $page++) {
            Cache::forget($this->indexCacheKey($page));
        }

        /* На случай, если запрос пришёл со страницей за пределами текущего диапазона. */
        Cache::forget($this->indexCacheKey(max(1, (int) request()->query('page', 1))));
    }

    /**
     * ЛР11: настроено ли вещание через Pusher. Проверяем не только драйвер,
     * но и сами ключи — с заглушками из .env.example отправка всё равно упадёт.
     */
    private function broadcastingConfigured(): bool
    {
        if (config('broadcasting.default') !== 'pusher') {
            return false;
        }

        $connection = config('broadcasting.connections.pusher');

        foreach (['app_id', 'key', 'secret'] as $field) {
            $value = strtolower(trim((string) ($connection[$field] ?? '')));

            if ($value === '' || str_contains($value, 'your-')) {
                return false;
            }
        }

        return true;
    }
}
