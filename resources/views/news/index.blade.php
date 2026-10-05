@extends('layouts.app')

@section('title', 'Новости')

@section('content')
    <h2>Новости</h2>

    @if (session('success'))
        <div style="margin-top:12px; padding:10px 14px; background:#e8f5e9; border:1px solid #a5d6a7; border-radius:6px; color:#2e7d32;">
            {{ session('success') }}
        </div>
    @endif

    @forelse($articles as $article)
        <article style="margin-top:20px; padding:16px 20px; background:#fff; border:1px solid #ddd; border-radius:8px;">
            <h3 style="margin-bottom:8px;">
                <a href="{{ route('news.show', $article) }}" style="color:#2c3e50; text-decoration:none;">{{ $article->title }}</a>
            </h3>
            @if ($article->image)
                <img src="{{ $article->image }}" alt="{{ $article->title }}" style="max-width:100%; max-height:200px; border-radius:6px; margin-bottom:8px;">
            @endif
            <p style="line-height:1.6;">{{ \Illuminate\Support\Str::limit($article->content, 300) }}</p>
            <small style="color:#777;">{{ $article->created_at->format('d.m.Y H:i') }} · комментариев: {{ $article->comments_count }} · <a href="{{ route('news.show', $article) }}">Читать далее</a></small>
        </article>
    @empty
        <p style="margin-top:20px;">Новостей пока нет.</p>
    @endforelse

    <div style="margin-top:24px;">
        {{ $articles->links() }}
    </div>
@endsection