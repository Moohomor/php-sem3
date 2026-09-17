<?php

namespace App\Http\Controllers;

use App\Mail\NewArticleMail;
use App\Jobs\VeryLongJob;
use App\Models\Article;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ArticleController extends Controller
{
    public function index()
    {
        $articles = Article::paginate(5);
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

        $moderators = User::whereHas('role', fn ($q) => $q->where('slug', 'moderator'))->get();
        VeryLongJob::dispatch($article->id);

        return redirect()->route('news.show', $article)
            ->with('success', 'Новость успешно добавлена.');
    }

    public function show(Article $article)
    {
        return view('news.show', compact('article'));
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
}