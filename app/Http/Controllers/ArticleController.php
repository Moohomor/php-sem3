<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function index()
    {
        $articles = Article::paginate(5);
        return view('news.index', compact('articles'));
    }

    public function create()
    {
        return view('news.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'image' => ['nullable', 'string', 'url', 'max:255'],
        ]);

        $article = Article::create($validated);

        return redirect()->route('news.show', $article)
            ->with('success', 'Новость успешно добавлена.');
    }

    public function show(Article $article)
    {
        return view('news.show', compact('article'));
    }

    public function edit(Article $article)
    {
        return view('news.edit', compact('article'));
    }

    public function update(Request $request, Article $article)
    {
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
        $article->delete();

        return redirect()->route('news')
            ->with('success', 'Новость удалена.');
    }
}