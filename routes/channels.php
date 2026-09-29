<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
| Публичный канал "news" (ЛР11): авторизация разрешена всем,
| т.к. канал не приватный — Channel в ArticleCreated::broadcastOn().
*/

Broadcast::channel('news', function ($user) {
    return true;
});