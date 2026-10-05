@extends('layouts.error')

@section('code', '419')
@section('title', 'Страница устарела')

@section('description', 'Сессия истекла, пока вы заполняли форму, либо не совпал защитный токен CSRF.')

@section('hint')
    Обновите страницу и отправьте форму заново — данные придётся ввести повторно.
@endsection