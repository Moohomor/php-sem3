@extends('layouts.app')

@section('title', 'Модерация комментариев')

@section('content')
    <h2>Модерация комментариев</h2>
    <p style="margin-top:8px; color:#777;">Комментарии, ожидающие проверки. Примите или отклоните каждый из них.</p>

    @if (session('success'))
        <div style="margin-top:12px; padding:10px 14px; background:#e8f5e9; border:1px solid #a5d6a7; border-radius:6px; color:#2e7d32;">
            {{ session('success') }}
        </div>
    @endif

    @forelse($comments as $comment)
        <div style="margin-top:12px; padding:12px 16px; background:#fff; border:1px solid #ddd; border-radius:8px;">
            <strong>{{ $comment->user?->name ?? $comment->author }}</strong>
            <small style="color:#777;"> → <a href="{{ route('news.show', $comment->article_id) }}">{{ $comment->article->title }}</a> · {{ $comment->created_at->format('d.m.Y H:i') }}</small>
            <p style="margin-top:6px; line-height:1.5;">{{ $comment->content }}</p>

            <div style="margin-top:10px;">
                @can('approve', $comment)
                    <form method="POST" action="{{ route('comments.approve', $comment) }}" style="display:inline; margin-right:8px;">
                        @csrf
                        <button type="submit"
                                style="padding:6px 14px; background:#27ae60; color:#fff; border:none; border-radius:6px; cursor:pointer;">Принять</button>
                    </form>
                @endcan

                @can('reject', $comment)
                    <form method="POST" action="{{ route('comments.reject', $comment) }}" style="display:inline;"
                          onsubmit="return confirm('Отклонить и удалить комментарий?');">
                        @csrf
                        <button type="submit"
                                style="padding:6px 14px; background:#c0392b; color:#fff; border:none; border-radius:6px; cursor:pointer;">Отклонить</button>
                    </form>
                @endcan

                @cannot('approve', $comment)
                    <small style="color:#777;">Свой комментарий — его одобрит другой модератор.</small>
                @endcannot
            </div>
        </div>
    @empty
        <p style="margin-top:20px;">Нет комментариев, ожидающих модерации.</p>
    @endforelse

    <div style="margin-top:24px;">
        {{ $comments->links() }}
    </div>
@endsection