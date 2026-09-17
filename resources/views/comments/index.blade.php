@extends('layouts.app')

@section('title', 'Комментарии')

@section('content')
    <h2>Комментарии</h2>

    @forelse($comments as $comment)
        <div style="margin-top:12px; padding:12px 16px; background:#fff; border:1px solid #ddd; border-radius:8px;">
            <strong>{{ $comment->user?->name ?? $comment->author }}</strong>
            <small style="color:#777;"> → <a href="{{ route('news.show', $comment->article_id) }}">{{ $comment->article->title }}</a> · {{ $comment->created_at->format('d.m.Y H:i') }}</small>
            <p style="margin-top:6px; line-height:1.5;">{{ $comment->content }}</p>
        </div>
    @empty
        <p style="margin-top:20px;">Комментариев пока нет.</p>
    @endforelse

    <div style="margin-top:24px;">
        {{ $comments->links() }}
    </div>
@endsection