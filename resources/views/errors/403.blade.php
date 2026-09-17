@extends('layouts.app')

@section('title', 'Доступ запрещён')

@section('content')
    <h2>403 · Доступ запрещён</h2>
    <p style="margin-top:12px; line-height:1.6;">{{ $message ?? 'У вас нет прав для выполнения этого действия.' }}</p>
    <p style="margin-top:16px;"><a href="{{ route('news') }}">&larr; Вернуться к новостям</a></p>
@endsection