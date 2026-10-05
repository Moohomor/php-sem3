@extends('layouts.error')

@section('code', '429')
@section('title', 'Слишком много запросов')

@section('description', 'Вы отправили слишком много запросов подряд. Нужно немного подождать.')

@section('hint')
    Повторите попытку через минуту.
@endsection