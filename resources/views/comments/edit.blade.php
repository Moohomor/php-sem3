@extends('layouts.app')

@section('title', 'Редактирование комментария')

@section('content')
    <h2>Редактирование комментария</h2>

    @if ($errors->any())
        <div style="margin-top:16px; padding:12px 16px; background:#fdecea; border:1px solid #f5c6cb; border-radius:6px; color:#721c24;">
            <strong>Исправьте ошибки в форме:</strong>
            <ul style="margin:8px 0 0 20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('comments.update', $comment) }}" style="margin-top:20px; max-width:520px;">
        @csrf
        @method('PUT')

        <label for="content" style="display:block; margin-bottom:4px; font-weight:bold;">Комментарий</label>
        <textarea id="content" name="content" rows="5" required
                  style="width:100%; margin-bottom:16px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">{{ old('content', $comment->content) }}</textarea>

        <button type="submit" style="padding:10px 18px; background:#2c3e50; color:#fff; border:none; border-radius:6px; cursor:pointer;">Сохранить</button>
        <a href="{{ route('news.show', $comment->article_id) }}" style="margin-left:12px;">Отмена</a>
    </form>
@endsection