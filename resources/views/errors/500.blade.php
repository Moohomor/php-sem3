@extends('layouts.error')

@section('code', '500')
@section('title', 'Внутренняя ошибка сервера')

@section('description', 'Сервер не смог обработать запрос. Мы уже записали подробности в лог.')

@section('hint')
    Посмотреть лог: <code>make logs</code>.
    В режиме отладки (<code>APP_DEBUG=true</code>) вместо этой страницы
    показывается подробный стекрейс.
@endsection