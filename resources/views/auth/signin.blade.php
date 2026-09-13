@extends('layouts.app')

@section('title', 'Регистрация')

@section('content')
    <h2>Регистрация</h2>

    @if ($errors->any())
        <div style="margin-top:16px; padding:12px 16px; background:#fdecea; border:1px solid #f5c6cb; border-radius:6px; color:#721c24;">
            <strong>Исправьте ошибки в форме:</strong>
            <ul style="margin:8px 0 0 20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('signin') }}" style="margin-top:20px; max-width:360px;">
        @csrf

        <label for="name" style="display:block; margin-bottom:4px; font-weight:bold;">Имя</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
               style="width:100%; margin-bottom:16px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">

        <label for="email" style="display:block; margin-bottom:4px; font-weight:bold;">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required
               style="width:100%; margin-bottom:16px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">

        <label for="password" style="display:block; margin-bottom:4px; font-weight:bold;">Пароль</label>
        <input id="password" type="password" name="password" required
               style="width:100%; margin-bottom:20px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">

        <button type="submit" style="padding:10px 18px; background:#2c3e50; color:#fff; border:none; border-radius:6px; cursor:pointer;">
            Зарегистрироваться
        </button>
    </form>
@endsection