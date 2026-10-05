# Демонстрация лабораторных работ

Краткая шпаргалка: что показать и какими командами пользоваться.
Полный список команд — `make help`.

## Подготовка (один раз)

```bash
make setup      # composer install, .env, ключ, миграции, сборка фронтенда, seed
make doctor     # проверка: миграции, роли, почта, Pusher, очередь
```

Учётные записи после `make seed`:

| Роль      | E-mail                  | Пароль     |
|-----------|-------------------------|------------|
| Модератор | `moderator@example.com` | `password` |
| Читатель  | `test@example.com`      | `password` |

Демо-адреса стоят на зарезервированном домене `example.com` (RFC 2606),
который не принимает почту. `VeryLongJob` такие адреса пропускает с
предупреждением в логе — иначе SMTP отвечает `550` и отклоняет письмо
целиком. Чтобы получать письма на свой адрес, сделайте себя модератором:

```bash
make user EMAIL=ваш@адрес ROLE=moderator
```

## Запуск на демонстрации

```bash
make serve        # http://localhost:8000  (в одном терминале)
make queue-work   # воркер очереди          (в другом терминале)
```

**Без второго терминала письма при создании статей не отправляются.**
`make mail-check` работает и без воркера — он отправляет письмо сразу,
а статья кладёт задание в очередь, которую разбирает отдельный процесс.
Проверить можно так: `make queue-status` — если там есть ожидающие
задания, воркер не запущен.

## Управление пользователями и ролями (ЛР7)

```bash
make moderator                        # модератор moderator@example.com / password
make reader                           # читатель reader@example.com / password
make user EMAIL=ivan@example.com ROLE=reader PASSWORD=secret
make user EMAIL=ivan@example.com ROLE=moderator   # смена роли
make user EMAIL=api@example.com ROLE=reader NAME=API   # задать имя
make user-list                        # таблица: e-mail, роли, число комментариев
make roles                            # роли и число пользователей в каждой
make user-password EMAIL=x PASSWORD=y # сброс пароля
make tokens                           # выданные Sanctum-токены
```

Артизаны, если нужен полный набор опций:

```bash
php artisan user:make b@example.com --role=moderator --password=secret --show-token
php artisan user:list --role=reader
php artisan roles:list
php artisan user:password b@example.com
php artisan tokens:list --revoke=3
```

## Данные

```bash
make seed                          # роли + модератор + читатель + статьи + комментарии
make demo-data ARTICLES=20 MODERATED=8 PENDING=4
make migrate-fresh                 # полный сброс БД с данными
make migrate-status
make rollback
```

## Очередь (ЛР10)

```bash
make queue-status          # сколько ждёт, сколько в работе, сколько упало
make queue-status-failed   # упавшие с текстом исключения
make queue-retry FAILED=all
make queue-forget FAILED=all
make queue-flush
```

Сценарий: модератор создаёт новость → в `jobs` появляются два задания
(`VeryLongJob` на письмо и вещание события) → `make queue-work` их разбирает.

## Почта (ЛР8)

```bash
make mail-check              # только показать настройки SMTP
make mail-check TO=you@mail.ru   # отправить проверочное письмо
```

Если выводится `MAIL_PASSWORD выглядит как заглушка` — впишите в `.env`
пароль доверенного приложения mail.ru и выполните `make config-clear`.
Проверить можно так:

```bash
make config-clear && make mail-check TO=you@mail.ru
```

## Pusher (ЛР11)

```bash
make broadcast-check              # показать настройки вещания
make broadcast-check ARTICLE=1    # отправить событие о статье
```

Перед демонстрацией впишите в `.env` ключи из
<https://dashboard.pusher.com>, затем:

```bash
make config-clear && make build
```

## Проверка перед сдачей

```bash
make check          # doctor + все тесты
make test           # только тесты (95 шт.)
make test-filter FILTER=RoleRelationship
make pint           # форматирование по правилам проекта
```

## Что на какой странице

| Страница                | Что показывает                                        | Лабы |
|-------------------------|-------------------------------------------------------|-------|
| `/`                     | Таблица новостей из `public/data.json`               | ЛР1, ЛР2 |
| `/about`, `/contacts`   | Статические страницы, контакты — массив во `view`     | ЛР1 |
| `/gallery`, `/gallery/1`| Галерея и полная картинка                             | ЛР2 |
| `/signin`               | Регистрация; `Accept: application/json` → json-ответ  | ЛР3 |
| `/news`                 | Новости с пагинацией и счётчиком комментариев         | ЛР4, ЛР5 |
| `/news/{id}`            | Статья, комментарии, форма ответа                     | ЛР5, ЛР9 |
| `/news/create`          | Создание статьи — только модератор                    | ЛР5, ЛР7 |
| `/login`, `/logout`     | Вход (выдаёт Sanctum-токен) и выход                   | ЛР6 |
| `/comments`             | Промодерированные комментарии                         | ДЗ3 |
| `/comments/create`      | Форма нового комментария                              | ДЗ3 |
| `/comments/{id}`        | Отдельный комментарий — автор или модератор           | ДЗ4 |
| `/comments/moderation`  | Очередь модерации: принять / отклонить                | ЛР9 |

Сценарий проверки прав: войти читателем → в меню есть только
«Добавить комментарий», `/news/create` и `/comments/moderation` дают 403.
Войти модератором → доступны «Создать новость» и «Модерация».
