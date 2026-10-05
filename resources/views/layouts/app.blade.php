<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield("title", "Мой сайт")</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; color: #333; min-height: 100vh; display: flex; flex-direction: column; }
        header { background: #2c3e50; color: #fff; padding: 20px 40px; display: flex; align-items: center; justify-content: space-between; }
        header h1 { font-size: 1.4rem; }
        nav a { color: #ecf0f1; text-decoration: none; margin-left: 24px; font-size: 1rem; transition: color .2s; }
        nav a:hover { color: #3498db; }
        main { flex: 1; max-width: 900px; width: 100%; margin: 30px auto; padding: 0 20px; }
        footer { background: #2c3e50; color: #bdc3c7; text-align: center; padding: 16px; font-size: .9rem; }
    </style>
</head>
<body>
    <header>
        <h1>Мой сайт</h1>
        <nav>
            <a href="{{ route("home") }}">Главная</a>
            <a href="{{ route("about") }}">О нас</a>
            <a href="{{ route("contacts") }}">Контакты</a>
            <a href="{{ route("news") }}">Новости</a>
            @auth
                <span style="color:#ecf0f1;">{{ Auth::user()->name }}</span>
                @can('create', App\Models\Comment::class)
                    <a href="{{ route("comments.create") }}">Добавить комментарий</a>
                @endcan
                @can('create', App\Models\Article::class)
                    <a href="{{ route("news.create") }}">Создать новость</a>
                @endcan
                @can('moderate-comments')
                    <a href="{{ route("comments.moderation") }}">Модерация</a>
                @endcan
                <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" style="background:none; border:none; color:#ecf0f1; cursor:pointer; font-size:1rem; margin-left:24px;">Выйти</button>
                </form>
            @else
                <a href="{{ route("signin") }}">Регистрация</a>
                <a href="{{ route("login") }}">Вход</a>
            @endauth
        </nav>
    </header>
    <main>
        @yield("content")
    </main>
    @isset($success)
        @if ($success)
            <div style="max-width:900px; width:100%; margin:16px auto 0; padding:10px 14px;
                        background:#e8f5e9; border:1px solid #a5d6a7; border-radius:6px; color:#2e7d32;">
                {{ $success }}
            </div>
        @endif
    @endisset

    <footer>
        ФИО: Каргин Марк Александрович, группа: 251-321
    </footer>

    {{-- ЛР11: точка монтирования Vue-компонента с онлайн-уведомлениями --}}
    <div id="app"></div>
</body>
</html>
