@extends('layouts.app')

@section('title', 'Галерея')

@section('content')
    <h2>Галерея</h2>

    <p style="margin-top:8px; color:#777;">
        На главной странице картинка <code>preview_image</code> ведёт на страницу галереи,
        где показана полная картинка <code>full_image</code>.
    </p>

    @forelse($items as $item)
        <div style="margin-top:20px; padding:14px 18px; background:#fff; border:1px solid #ddd; border-radius:8px;">
            <h3 style="margin-bottom:8px;">
                <a href="{{ route('gallery', $item['id']) }}" style="color:#2c3e50; text-decoration:none;">{{ $item['name'] }}</a>
            </h3>
            <small style="color:#777;">{{ $item['date'] }}</small>
            <p style="margin-top:8px; line-height:1.6;">{{ $item['shortDesc'] }}</p>
            <a href="{{ route('gallery', $item['id']) }}">Открыть полную картинку</a>
        </div>
    @empty
        <p style="margin-top:20px;">Записей в public/data.json нет.</p>
    @endforelse
@endsection
