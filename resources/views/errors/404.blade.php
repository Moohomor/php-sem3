@extends('layouts.error')

@section('code', '404')
@section('title', 'Страница не найдена')

@section('description', 'Такой страницы на сайте нет. Возможно, в адресе опечатка или ссылка устарела.')

@section('hint')
    Проверьте адрес: <code>{{ request()->path() }}</code>
@endsection

@section('actions')
    <a href="{{ url('/news') }}">К новостям</a>
    <a href="{{ url('/gallery') }}">В галерею</a>
    <a href="{{ url('/') }}">На главную</a>
@endsection