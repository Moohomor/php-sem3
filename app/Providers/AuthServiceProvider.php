<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use App\Policies\ArticlePolicy;
use App\Policies\CommentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Способы, которые модератор не может применить к СВОИМ комментариям:
     * иначе он сам себя правит и сам себя одобряет.
     *
     * Для них хук Gate::before не решает исход — вердикт остаётся за политикой
     * CommentPolicy, которая возвращает false для собственных комментариев.
     */
    private const SELF_RESTRICTED_ABILITIES = ['update', 'approve', 'reject'];

    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services: policies and the moderator gate hook.
     */
    public function boot(): void
    {
        Gate::policy(Article::class, ArticlePolicy::class);
        Gate::policy(Comment::class, CommentPolicy::class);

        /*
         * ЛР7: хук шлюза, который проверяется ПЕРЕД всеми остальными проверками.
         * Модератору доступны любые действия без исключения — кроме действий
         * над собственными комментариями: там решение принимает политика.
         */
        Gate::before(function (User $user, string $ability, array $arguments = []) {
            if (! $user->isModerator()) {
                return null;
            }

            $comment = $arguments[0] ?? null;

            /* Свой комментарий: отдаём проверку политике, чтобы получить 403. */
            if ($comment instanceof Comment
                && $comment->user_id === $user->id
                && in_array($ability, self::SELF_RESTRICTED_ABILITIES, true)
            ) {
                return null;
            }

            return true;
        });

        /* Управление новостями — только модератор (используется в middleware can:manage-articles) */
        Gate::define('manage-articles', fn (User $user) => $user->isModerator());

        /* Модерация комментариев (ЛР9) — только модератор */
        Gate::define('moderate-comments', fn (User $user) => $user->isModerator());
    }
}
