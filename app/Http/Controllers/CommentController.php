<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function index()
    {
        $comments = Comment::with('article', 'user')->moderated()->latest()->paginate(10);
        return view('comments.index', compact('comments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'article_id' => ['required', 'exists:articles,id'],
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $validated['user_id'] = $request->user()->id;
        $validated['author'] = $request->user()->name;
        $validated['is_moderated'] = false;

        Comment::create($validated);

        return redirect()->route('news.show', $validated['article_id'])
            ->with('success', 'Комментарий добавлен и ожидает модерации.');
    }

    /** ЛР9: список комментариев, ожидающих модерации (только модератор). */
    public function moderation()
    {
        Gate::authorize('moderate-comments');

        $comments = Comment::with('article', 'user')->unmoderated()->latest()->paginate(20);

        return view('comments.moderation', compact('comments'));
    }

    /** ЛР9: принять комментарий. */
    public function approve(Comment $comment)
    {
        Gate::authorize('moderate-comments');

        $comment->update(['is_moderated' => true]);

        return redirect()->route('comments.moderation')
            ->with('success', 'Комментарий принят и опубликован.');
    }

    /** ЛР9: отклонить (удалить) комментарий. */
    public function reject(Comment $comment)
    {
        Gate::authorize('moderate-comments');

        $comment->delete();

        return redirect()->route('comments.moderation')
            ->with('success', 'Комментарий отклонён и удалён.');
    }

    public function show(Comment $comment)
    {
        return redirect()->route('news.show', $comment->article_id);
    }

    public function edit(Comment $comment)
    {
        Gate::authorize('update-comment', $comment);

        return view('comments.edit', compact('comment'));
    }

    public function update(Request $request, Comment $comment)
    {
        Gate::authorize('update-comment', $comment);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $comment->update($validated);

        return redirect()->route('news.show', $comment->article_id)
            ->with('success', 'Комментарий обновлён.');
    }

    public function destroy(Comment $comment)
    {
        Gate::authorize('delete-comment', $comment);

        $comment->delete();

        return redirect()->route('news.show', $comment->article_id)
            ->with('success', 'Комментарий удалён.');
    }
}
