@extends('layouts.app')

@section('title', 'Новость: ' . $article->title)

@section('content')
    <h2>{{ $article->title }}</h2>

    @if (session('success'))
        <div style="margin-top:12px; padding:10px 14px; background:#e8f5e9; border:1px solid #a5d6a7; border-radius:6px; color:#2e7d32;">
            {{ session('success') }}
        </div>
    @endif

    @if ($article->image)
        <img src="{{ $article->image }}" alt="{{ $article->title }}" style="margin-top:16px; max-width:100%; max-height:300px; border-radius:8px;">
    @endif

    <p style="margin-top:16px; line-height:1.7; white-space:pre-line;">{{ $article->content }}</p>

    <small style="color:#777; display:block; margin-top:16px;">{{ $article->created_at->format('d.m.Y H:i') }}</small>

    <div style="margin-top:20px;">
        <a href="{{ route('news') }}" style="margin-right:12px;">&larr; К списку новостей</a>
        @can('update', $article)
            <a href="{{ route('news.edit', $article) }}" style="margin-right:12px;">Редактировать</a>
        @endcan
        @can('delete', $article)
            <form method="POST" action="{{ route('news.destroy', $article) }}" style="display:inline;"
                  onsubmit="return confirm('Удалить новость?');">
                @csrf
                @method('DELETE')
                <button type="submit" style="background:none; border:none; color:#c0392b; cursor:pointer; text-decoration:underline; font-size:1rem;">Удалить</button>
            </form>
        @endcan
    </div>

    <hr style="margin:28px 0; border:none; border-top:1px solid #ddd;">

    <h3>Комментарии ({{ $comments->count() }})</h3>

    @forelse($comments as $comment)
        <div style="margin-top:12px; padding:12px 16px; background:#fff; border:1px solid #ddd; border-radius:8px;">
            <strong>{{ $comment->user?->name ?? $comment->author }}</strong>
            <small style="color:#777;"> · {{ $comment->created_at->format('d.m.Y H:i') }}</small>
            <p style="margin-top:6px; line-height:1.5;">{{ $comment->content }}</p>
            <div style="margin-top:8px;">
                @can('update', $comment)
                <a href="{{ route('comments.edit', $comment) }}" style="margin-right:10px; font-size:.9rem;">Редактировать</a>
                @endcan

                @can('delete', $comment)
                <form method="POST" action="{{ route('comments.destroy', $comment) }}" style="display:inline;"
                      onsubmit="return confirm('Удалить комментарий?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" style="background:none; border:none; color:#c0392b; cursor:pointer; font-size:.9rem; text-decoration:underline;">Удалить</button>
                </form>
                @endcan
            </div>
        </div>
    @empty
        <p style="margin-top:12px; color:#777;">Комментариев пока нет.</p>
    @endforelse

    <h3 style="margin-top:28px;">Оставить комментарий</h3>

    @auth
        <form method="POST" action="{{ route('comments.store') }}" style="margin-top:12px; max-width:520px;">
            @csrf
            <input type="hidden" name="article_id" value="{{ $article->id }}">

            <label for="content" style="display:block; margin-bottom:4px; font-weight:bold;">Комментарий</label>
            <textarea id="content" name="content" rows="4" required
                      style="width:100%; margin-bottom:16px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">{{ old('content') }}</textarea>

            @error('content')
                <div style="color:#c0392b; margin-bottom:10px;">{{ $message }}</div>
            @enderror

            <button type="submit" style="padding:10px 18px; background:#2c3e50; color:#fff; border:none; border-radius:6px; cursor:pointer;">Отправить</button>
        </form>
        <p style="margin-top:8px; font-size:.85rem; color:#777;">
            Комментарий появится на странице после проверки модератором.
        </p>
    @else
        <p style="margin-top:12px; color:#777;">
            Чтобы оставить комментарий,
            <a href="{{ route('login') }}">войдите</a>
            или <a href="{{ route('signin') }}">зарегистрируйтесь</a>.
        </p>
    @endauth
@endsection