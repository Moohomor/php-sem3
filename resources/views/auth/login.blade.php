@extends('layouts.app')

@section('title', 'Вход')

@section('content')
    <h2>Вход</h2>

    @if (session('success'))
        <div style="margin-top:12px; padding:10px 14px; background:#e8f5e9; border:1px solid #a5d6a7; border-radius:6px; color:#2e7d32;">
            {{ session('success') }}
        </div>
    @endif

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

    <form method="POST" action="{{ route('login.attempt') }}" style="margin-top:20px; max-width:360px;">
        @csrf

        <label for="email" style="display:block; margin-bottom:4px; font-weight:bold;">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
               style="width:100%; margin-bottom:16px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">

        <label for="password" style="display:block; margin-bottom:4px; font-weight:bold;">Пароль</label>
        <input id="password" type="password" name="password" required
               style="width:100%; margin-bottom:20px; padding:8px 10px; border:1px solid #ccc; border-radius:6px;">

        <button type="submit" style="padding:10px 18px; background:#2c3e50; color:#fff; border:none; border-radius:6px; cursor:pointer;">
            Войти
        </button>

        <p style="margin-top:14px; font-size:.9rem;">
            Нет аккаунта? <a href="{{ route('signin') }}">Зарегистрируйтесь</a>.
        </p>
    </form>
@endsection