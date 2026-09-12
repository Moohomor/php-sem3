@extends('layouts.app')

@section('title', 'Главная страница')

@section('content')
    <h2>Добро пожаловать!</h2>
    <p style="margin-top:12px; margin-bottom:20px; line-height:1.7;">Новости нашего сайта:</p>
    <table style="border-collapse:collapse; width:100%;">
        <tr style="background:#2c3e50; color:#fff;">
            <th style="padding:10px 12px; text-align:left;">ID</th>
            <th style="padding:10px 12px; text-align:left;">Заголовок</th>
            <th style="padding:10px 12px; text-align:left;">Описание</th>
            <th style="padding:10px 12px; text-align:left;">Превью</th>
        </tr>
        @foreach($items as $item)
        <tr style="border-bottom:1px solid #ddd;">
            <td style="padding:8px 12px;">{{ $item["id"] }}</td>
            <td style="padding:8px 12px;">{{ $item["title"] }}</td>
            <td style="padding:8px 12px;">{{ $item["description"] }}</td>
            <td style="padding:8px 12px;">
                <a href="{{ route('gallery', $item["id"]) }}">
                    <img src="{{ asset($item["preview_image"]) }}" alt="Preview" style="width:80px; height:60px; object-fit:cover; border-radius:4px;">
                </a>
            </td>
        </tr>
        @endforeach
    </table>
@endsection
