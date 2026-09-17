<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index()
    {
        $comments = Comment::with('article')->latest()->paginate(10);
        return view('comments.index', compact('comments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'article_id' => ['required', 'exists:articles,id'],
            'author' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:2000'],
        ]);

        Comment::create($validated);

        return redirect()->route('news.show', $validated['article_id'])
            ->with('success', 'Комментарий добавлен.');
    }

    public function show(Comment $comment)
    {
        return redirect()->route('news.show', $comment->article_id);
    }

    public function edit(Comment $comment)
    {
        return view('comments.edit', compact('comment'));
    }

    public function update(Request $request, Comment $comment)
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $comment->update($validated);

        return redirect()->route('news.show', $comment->article_id)
            ->with('success', 'Комментарий обновлён.');
    }

    public function destroy(Comment $comment)
    {
        $comment->delete();

        return redirect()->route('news.show', $comment->article_id)
            ->with('success', 'Комментарий удалён.');
    }
}