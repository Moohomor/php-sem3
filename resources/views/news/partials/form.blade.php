<div>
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

    <form method="POST" action="{{ $action }}" style="margin-top:20px;">
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <label for="title" style="display:block; margin-bottom:4px; font-weight:bold;">Заголовок</label>
        <input id="title" type="text" name="title" value="{{ old('title', $article?->title ?? '') }}" required
               style="width:100%; margin-bottom:16px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">

        <label for="image" style="display:block; margin-bottom:4px; font-weight:bold;">Ссылка на изображение</label>
        <input id="image" type="text" name="image" value="{{ old('image', $article?->image ?? '') }}"
               style="width:100%; margin-bottom:16px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">

        <label for="content" style="display:block; margin-bottom:4px; font-weight:bold;">Содержание</label>
        <textarea id="content" name="content" rows="10" required
                  style="width:100%; margin-bottom:20px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">{{ old('content', $article?->content ?? '') }}</textarea>

        <button type="submit" style="padding:10px 18px; background:#2c3e50; color:#fff; border:none; border-radius:6px; cursor:pointer;">
            {{ $submitLabel }}
        </button>
    </form>
</div>