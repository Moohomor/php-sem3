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

/*
 * Канал авторизации пользователя для Pusher: понадобится, если в ЛР11
 * канал сделать приватным (PrivateChannel вместо Channel).
 */
Broadcast::channel('App.Models.User.{id}', function ($user, int $id) {
    return (int) $user->id === $id;
});
