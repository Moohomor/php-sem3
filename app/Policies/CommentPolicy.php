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
     * Редактирование: только автор комментария.
     *
     * Модератор не правит собственные комментарии — даже как их автор
     * (разделение прав: модератор не должен быть судьёй самому себе).
     * Чужие комментарии модератор править может, это проверяет Gate::before.
     */
    public function update(User $user, Comment $comment): bool
    {
        return ! $user->isModerator() && $comment->user_id === $user->id;
    }

    /**
     * Одобрение комментария: модератор, но не его автор.
     */
    public function approve(User $user, Comment $comment): bool
    {
        return $user->isModerator() && $comment->user_id !== $user->id;
    }

    /**
     * Отклонение комментария: модератор, но не его автор.
     */
    public function reject(User $user, Comment $comment): bool
    {
        return $user->isModerator() && $comment->user_id !== $user->id;
    }

    /**
     * Удаление: автор комментария или модератор.
     */
    public function delete(User $user, Comment $comment): bool
    {
        return $comment->user_id === $user->id || $user->isModerator();
    }
}
