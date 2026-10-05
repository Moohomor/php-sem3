@extends('layouts.app')

@section('title', 'Новый комментарий')

@section('content')
    <h2>Новый комментарий</h2>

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

    <form method="POST" action="{{ route('comments.store') }}" style="margin-top:20px; max-width:520px;">
        @csrf

        <label for="article_id" style="display:block; margin-bottom:4px; font-weight:bold;">Новость</label>
        <select id="article_id" name="article_id" required
                style="width:100%; margin-bottom:16px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">
            <option value="">— выберите новость —</option>
            @foreach ($articles as $article)
                <option value="{{ $article->id }}" @selected(old('article_id', $comment->article_id) == $article->id)>
                    {{ $article->title }}
                </option>
            @endforeach
        </select>
        @error('article_id')
            <div style="color:#c0392b; margin:-10px 0 10px;">{{ $message }}</div>
        @enderror

        <label for="content" style="display:block; margin-bottom:4px; font-weight:bold;">Комментарий</label>
        <textarea id="content" name="content" rows="5" required
                  style="width:100%; margin-bottom:16px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">{{ old('content') }}</textarea>
        @error('content')
            <div style="color:#c0392b; margin-bottom:10px;">{{ $message }}</div>
        @enderror

        <button type="submit" style="padding:10px 18px; background:#2c3e50; color:#fff; border:none; border-radius:6px; cursor:pointer;">Сохранить</button>
        <a href="{{ route('comments.index') }}" style="margin-left:12px;">Отмена</a>
    </form>
@endsection
