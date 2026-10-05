<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    /**
     * Любой авторизованный пользователь может оставить комментарий.
     */
    public function create(User $user): bool
    {
        return $user->isReader() || $user->isModerator();
    }

    /**
     * Список комментариев доступен авторизованным пользователям.
     */
    public function viewAny(User $user): bool
    {
        return $user->isReader() || $user->isModerator();
    }

    /**
     * Просмотр отдельного комментария: автор или модератор.
     */
    public function view(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id || $user->isModerator();
    }

    /**
     * Редактирование: автор комментария или модератор.
     */
    public function update(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id || $user->isModerator();
    }

    /**
     * Удаление: автор комментария или модератор.
     */
    public function delete(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id || $user->isModerator();
    }
}
