@extends('layouts.error')

@section('code', '403')
@section('title', 'Доступ запрещён')

@section('description', $message ?? 'У вас нет прав для этого действия.')

@section('hint')
    Права зависят от роли (ЛР7). Создать новость и модерировать комментарии может только модератор.
    Сменить роль: <code>make moderator</code>
@endsection

@section('actions')
    <a href="{{ url('/news') }}">К новостям</a>
    <a href="{{ url('/') }}">На главную</a>
@endsection