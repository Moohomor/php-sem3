@extends('layouts.error')

@section('code', '503')
@section('title', 'Сервис временно недоступен')

@section('description', 'Сайт на техническом обслуживании. Попробуйте зайти позже.')

@section('hint')
    Если это неожиданно, проверьте, не включён ли режим обслуживания:
    <code>php artisan up</code> вернёт сайт в работу.
@endsection