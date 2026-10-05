@extends('layouts.error')

@section('code', '401')
@section('title', 'Требуется авторизация')

@section('description', 'Чтобы посмотреть эту страницу, нужно войти в систему.')

@section('actions')
    <a href="{{ url('/login') }}">Войти</a>
    <a href="{{ url('/signin') }}">Зарегистрироваться</a>
    <a href="{{ url('/') }}">На главную</a>
@endsection