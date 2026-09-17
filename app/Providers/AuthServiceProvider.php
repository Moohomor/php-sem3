<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use App\Policies\ArticlePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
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

        Gate::before(function (User $user, string $ability) {
            return $user->isModerator() ? true : null;
        });

        Gate::define('update-comment', function (User $user, Comment $comment) {
            return $comment->user_id === $user->id || $user->isModerator();
        });

        Gate::define('delete-comment', function (User $user, Comment $comment) {
            return $comment->user_id === $user->id || $user->isModerator();
        });
    }
}