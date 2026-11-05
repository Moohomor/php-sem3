<?php

namespace App\Http\Controllers\Api;

use App\Events\ArticleCreated;
use App\Http\Controllers\Controller;
use App\Jobs\VeryLongJob;
use App\Models\Article;
use App\Models\User;
use App\Notifications\Unread;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * ЛР15: API-версия контроллера статей.
 *
 * Все методы возвращают response()->json() вместо view/redirect.
 * Защищённые операции доступны только модератору (auth:sanctum +
 * can:manage-articles в routes/api.php).
 */
class ArticleController extends Controller
{
    public function index(): JsonResponse
    {
        $articles = Article::withCount([
            'comments as comments_count' => fn ($q) => $q->moderated(),
        ])->latest()->paginate(5);

        return response()->json($articles);
    }

    /** Вместо формы создания отдаём описание ожидаемых полей. */
    public function create(): JsonResponse
    {
        $this->authorize('create', Article::class);

        return response()->json([
            'success' => true,
            'fields' => ['title', 'content', 'image'],
            'message' => 'Отправьте POST-запрос на /api/news для создания статьи.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Article::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'image' => ['nullable', 'string', 'url', 'max:255'],
        ]);

        $article = Article::create($validated);

        /* ЛР10: письмо модераторам — через очередь. */
        VeryLongJob::dispatch($article->id);

        /* ЛР11: вещание, если Pusher настроен настоящими ключами. */
        if ($this->broadcastingConfigured()) {
            event(new ArticleCreated($article));
        } else {
            Log::warning('API: событие ArticleCreated не отправлено — не настроен Pusher.');
        }

        /* ЛР12: уведомления всем читателям, кроме текущего пользователя. */
        $readers = User::whereKeyNot(Auth::id())->get();

        if ($readers->isNotEmpty()) {
            Notification::send($readers, new Unread($article));
        }

        /* ЛР13: API-изменения также сбрасывают кэш веб-страниц. */
        Cache::flush();

        return response()->json([
            'success' => true,
            'message' => 'Новость успешно добавлена.',
            'article' => $article,
        ], Response::HTTP_CREATED);
    }

    public function show(Article $article): JsonResponse
    {
        $comments = $article->comments()->moderated()->latest()->get();

        return response()->json([
            'success' => true,
            'article' => $article,
            'comments' => $comments,
        ]);
    }

    public function edit(Article $article): JsonResponse
    {
        $this->authorize('update', $article);

        return response()->json([
            'success' => true,
            'article' => $article,
        ]);
    }

    public function update(Request $request, Article $article): JsonResponse
    {
        $this->authorize('update', $article);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'image' => ['nullable', 'string', 'url', 'max:255'],
        ]);

        $article->update($validated);
        Cache::flush();

        return response()->json([
            'success' => true,
            'message' => 'Новость успешно обновлена.',
            'article' => $article->fresh(),
        ]);
    }

    public function destroy(Article $article): JsonResponse
    {
        $this->authorize('delete', $article);

        $article->delete();
        Cache::flush();

        return response()->json([
            'success' => true,
            'message' => 'Новость удалена.',
        ]);
    }

    /** ЛР11: проверка, что Pusher настроен не заглушками. */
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
