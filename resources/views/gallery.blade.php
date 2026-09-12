@extends('layouts.app')

@section('title', 'Галерея - ' . $item['title'])

@section('content')
    <h2>{{ $item['title'] }}</h2>
    <p style="margin-top:10px;">{{ $item['description'] }}</p>
    <div style="margin-top:20px;">
        <img src="{{ asset($item['full_image']) }}" alt="{{ $item['title'] }}" style="max-width:100%; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.15);">
    </div>
    <p style="margin-top:16px;"><a href="{{ route('home') }}">&larr; Назад к главной</a></p>
@endsection
