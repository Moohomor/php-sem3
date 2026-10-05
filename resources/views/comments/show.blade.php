@extends('layouts.app')

@section('title', 'Комментарий')

@section('content')
    <h2>Комментарий</h2>

    <div style="margin-top:16px; padding:14px 18px; background:#fff; border:1px solid #ddd; border-radius:8px;">
        <strong>{{ $comment->user?->name ?? $comment->author }}</strong>
        <small style="color:#777;"> · {{ $comment->created_at->format('d.m.Y H:i') }}</small>

        @unless ($comment->is_moderated)
            <p style="margin-top:6px; color:#b26a00;">Комментарий ожидает модерации.</p>
        @endunless

        <p style="margin-top:8px; line-height:1.5;">{{ $comment->content }}</p>
    </div>

    <div style="margin-top:20px;">
        <a href="{{ route('news.show', $comment->article_id) }}" style="margin-right:12px;">
            &larr; К новости «{{ $comment->article?->title }}»
        </a>

        @can('update', $comment)
            <a href="{{ route('comments.edit', $comment) }}" style="margin-right:12px;">Редактировать</a>
        @endcan

        @can('delete', $comment)
            <form method="POST" action="{{ route('comments.destroy', $comment) }}" style="display:inline;"
                  onsubmit="return confirm('Удалить комментарий?');">
                @csrf
                @method('DELETE')
                <button type="submit" style="background:none; border:none; color:#c0392b; cursor:pointer; text-decoration:underline; font-size:1rem;">Удалить</button>
            </form>
        @endcan
    </div>
@endsection
