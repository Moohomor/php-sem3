{{--
    Макет для страниц ошибок (404, 500 и т.д.).

    Намеренно НЕ наследует layouts.app: там @vite (падает без собранных
    ассетов) и @auth (падает, если сломалась БД). А ошибка 500 как раз
    означает, что что-то может быть сломано — страница ошибки обязана
    отрисоваться при любом состоянии приложения.

    Стили повторяют основной макет, чтобы страницы выглядели единообразно.
--}}
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Ошибка') — Мой сайт</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9; color: #333;
            min-height: 100vh; display: flex; flex-direction: column;
        }
        header { background: #2c3e50; color: #fff; padding: 20px 40px; display: flex; align-items: center; justify-content: space-between; }
        header h1 { font-size: 1.4rem; }
        nav a { color: #ecf0f1; text-decoration: none; margin-left: 24px; font-size: 1rem; transition: color .2s; }
        nav a:hover { color: #3498db; }
        main { flex: 1; max-width: 900px; width: 100%; margin: 30px auto; padding: 0 20px; }
        footer { background: #2c3e50; color: #bdc3c7; text-align: center; padding: 16px; font-size: .9rem; }

        .error-code { font-size: 4.5rem; font-weight: 700; color: #2c3e50; line-height: 1; }
        .error-title { font-size: 1.6rem; margin-top: 16px; }
        .error-text { margin-top: 12px; line-height: 1.7; color: #555; }
        .error-actions { margin-top: 24px; }
        .error-actions a, .error-actions button {
            display: inline-block; margin-right: 12px; margin-top: 8px;
            padding: 10px 18px; background: #2c3e50; color: #fff;
            border: none; border-radius: 6px; cursor: pointer;
            text-decoration: none; font-size: 1rem; font-family: inherit;
        }
        .error-actions a:hover, .error-actions button:hover { background: #34495e; }
        .error-hint { margin-top: 28px; padding: 12px 16px; background: #fff; border: 1px solid #ddd; border-radius: 8px; font-size: .9rem; color: #666; }
        .error-hint code { background: #f4f6f9; padding: 1px 5px; border-radius: 3px; }
    </style>
</head>
<body>
    <header>
        <h1>Мой сайт</h1>
        <nav>
            <a href="{{ url('/') }}">Главная</a>
            <a href="{{ url('/news') }}">Новости</a>
            <a href="{{ url('/about') }}">О нас</a>
            <a href="{{ url('/contacts') }}">Контакты</a>
        </nav>
    </header>

    <main>
        <div class="error-code">@yield('code', 'Ошибка')</div>
        <h2 class="error-title">@yield('title', 'Произошла ошибка')</h2>
        <p class="error-text">@yield('description', 'Попробуйте вернуться назад или перейти на главную страницу.')</p>

        @hasSection('hint')
            <div class="error-hint">@yield('hint')</div>
        @endif

        <div class="error-actions">
            @hasSection('actions')
                @yield('actions')
            @else
                <button type="button" onclick="history.back()">&larr; Вернуться назад</button>
                <a href="{{ url('/') }}">На главную</a>
            @endif
        </div>
    </main>

    <footer>
        ФИО: Каргин Марк Александрович, группа: 251-321
    </footer>
</body>
</html>