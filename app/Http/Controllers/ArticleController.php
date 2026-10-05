<?php

namespace App\Http\Controllers;

use App\Events\ArticleCreated;
use App\Jobs\VeryLongJob;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ArticleController extends Controller
{
    public function index()
    {
        /* withCount — счётчик комментариев без лишнего запроса на страницу. */
        $articles = Article::withCount(['comments as comments_count' => fn ($q) => $q->moderated()])
            ->latest()
            ->paginate(5);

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

        return redirect()->route('news.show', $article)
            ->with('success', 'Новость успешно добавлена.');
    }

    public function show(Article $article)
    {
        /* На странице статьи показываем только промодерированные комментарии (ЛР9). */
        $comments = $article->comments()->moderated()->latest()->get();

        return view('news.show', compact('article', 'comments'));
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

        return redirect()->route('news.show', $article)
            ->with('success', 'Новость успешно обновлена.');
    }

    public function destroy(Article $article)
    {
        $this->authorize('delete', $article);

        $article->delete();

        return redirect()->route('news')
            ->with('success', 'Новость удалена.');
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
