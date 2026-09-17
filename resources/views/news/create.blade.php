@extends('layouts.app')

@section('title', 'Создание новости')

@section('content')
    <h2>Создание новости</h2>

    @include('news.partials.form', [
        'action' => route('news.store'),
        'method' => 'POST',
        'submitLabel' => 'Создать',
        'article' => null,
    ])
@endsection