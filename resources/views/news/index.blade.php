@extends('layouts.app')

@section('title', 'Новости')

@section('content')
    <h2>Новости</h2>

    @forelse($articles as $article)
        <article style="margin-top:20px; padding:16px 20px; background:#fff; border:1px solid #ddd; border-radius:8px;">
            <h3 style="margin-bottom:8px;">{{ $article->title }}</h3>
            @if ($article->image)
                <img src="{{ $article->image }}" alt="{{ $article->title }}" style="max-width:100%; max-height:200px; border-radius:6px; margin-bottom:8px;">
            @endif
            <p style="line-height:1.6;">{{ $article->content }}</p>
            <small style="color:#777;">{{ $article->created_at->format('d.m.Y H:i') }}</small>
        </article>
    @empty
        <p style="margin-top:20px;">Новостей пока нет.</p>
    @endforelse
@endsection