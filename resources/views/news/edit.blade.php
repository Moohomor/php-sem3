@extends('layouts.app')

@section('title', 'Редактирование новости')

@section('content')
    <h2>Редактирование новости</h2>

    @include('news.partials.form', [
        'action' => route('news.update', $article),
        'method' => 'PUT',
        'submitLabel' => 'Сохранить',
        'article' => $article,
    ])
@endsection