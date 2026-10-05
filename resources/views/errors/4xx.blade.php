@extends('layouts.error')

@section('code', '4xx')
@section('title', 'Запрос не выполнен')

@section('description', 'Запрос содержит ошибку, и сервер отказался его обрабатывать.')

@section('hint')
    Вернитесь назад и повторите действие.
@endsection