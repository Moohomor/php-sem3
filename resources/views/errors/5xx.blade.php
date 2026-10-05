@extends('layouts.error')

@section('code', '5xx')
@section('title', 'Ошибка на сервере')

@section('description', 'Сервер не смог выполнить запрос из-за внутренней ошибки.')

@section('hint')
    Подробности записаны в лог: <code>make logs</code>
@endsection