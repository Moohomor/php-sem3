@extends('layouts.app')

@section('title', 'Галерея - ' . $item['name'])

@section('content')
    <h2>{{ $item['name'] }}</h2>
    @if($item['date'])
        <p style="margin-top:6px; color:#7f8c8d;">{{ $item['date'] }}</p>
    @endif
    @if($item['shortDesc'])
        <p style="margin-top:10px; font-weight:600;">{{ $item['shortDesc'] }}</p>
    @endif
    <p style="margin-top:10px; line-height:1.7;">{{ $item['desc'] }}</p>
    @if($item['full_image'])
        <div style="margin-top:20px;">
            <img src="{{ asset($item['full_image']) }}" alt="{{ $item['name'] }}" style="max-width:100%; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.15);">
        </div>
    @endif
    <p style="margin-top:16px;">
        <a href="{{ route('gallery.index') }}">&larr; Ко всем картинкам</a>
        <span style="margin:0 10px;">|</span>
        <a href="{{ route('home') }}">На главную</a>
    </p>
@endsection
