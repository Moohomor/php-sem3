<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function index(): View
    {
        $comments = Comment::with('article', 'user')->moderated()->latest()->paginate(10);

        return view('comments.index', compact('comments'));
    }

    /**
     * ДЗ3: форма создания комментария (CRUD-метод create).
     */
    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Comment::class);

        $articles = Article::orderBy('title')->get(['id', 'title']);

        $comment = new Comment([
            'article_id' => $request->integer('article_id') ?: null,
        ]);

        return view('comments.create', compact('comment', 'articles'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Comment::class);

        $validated = $request->validate([
            'article_id' => ['required', 'exists:articles,id'],
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $validated['user_id'] = $request->user()->id;
        $validated['author'] = $request->user()->name;

        /* ЛР9: комментарий появляется на странице только после модерации. */
        $validated['is_moderated'] = false;

        Comment::create($validated);

        /* ЛР13: страница статьи кэшируется — сбрасываем её после нового комментария. */
        $this->forgetArticleCache($validated['article_id']);

        return redirect()->route('news.show', $validated['article_id'])
            ->with('success', 'Комментарий добавлен и ожидает модерации.');
    }

    /** ЛР9: список комментариев, ожидающих модерации (только модератор). */
    public function moderation(): View
    {
        Gate::authorize('moderate-comments');

        $comments = Comment::with('article', 'user')->unmoderated()->latest()->paginate(20);

        return view('comments.moderation', compact('comments'));
    }

    /** ЛР9: принять комментарий. */
    public function approve(Comment $comment): RedirectResponse
    {
        Gate::authorize('approve', $comment);

        $comment->update(['is_moderated' => true]);

        /* ЛР13: комментарий стал видимым — обновляем кэш страницы статьи. */
        $this->forgetArticleCache($comment->article_id);

        return redirect()->route('comments.moderation')
            ->with('success', 'Комментарий принят и опубликован.');
    }

    /** ЛР9: отклонить (удалить) комментарий. */
    public function reject(Comment $comment): RedirectResponse
    {
        Gate::authorize('reject', $comment);

        $comment->delete();

        /* ЛР13: удалённый комментарий больше не должен попадать в кэш. */
        $this->forgetArticleCache($comment->article_id);

        return redirect()->route('comments.moderation')
            ->with('success', 'Комментарий отклонён и удалён.');
    }

    /**
     * ДЗ3: отдельная страница комментария.
     */
    public function show(Comment $comment): View
    {
        Gate::authorize('view', $comment);

        $comment->loadMissing('article', 'user');

        return view('comments.show', compact('comment'));
    }

    public function edit(Comment $comment): View
    {
        Gate::authorize('update', $comment);

        return view('comments.edit', compact('comment'));
    }

    public function update(Request $request, Comment $comment): RedirectResponse
    {
        Gate::authorize('update', $comment);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $comment->update($validated);

        /* ЛР13: текст комментария изменился — чистим кэш страницы статьи. */
        $this->forgetArticleCache($comment->article_id);

        return redirect()->route('news.show', $comment->article_id)
            ->with('success', 'Комментарий обновлён.');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $articleId = $comment->article_id;

        $comment->delete();

        /* ЛР13: удалённый комментарий больше не должен попадать в кэш. */
        $this->forgetArticleCache($articleId);

        return redirect()->route('news.show', $articleId)
            ->with('success', 'Комментарий удалён.');
    }

    /** ЛР13: сбрасывает кэш страницы статьи после изменения комментариев. */
    private function forgetArticleCache(int $articleId): void
    {
        Cache::forget('news.show.'.$articleId);
    }
}
