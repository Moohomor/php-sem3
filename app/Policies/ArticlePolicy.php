<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    /**
     * Create a new article (only moderator).
     */
    public function create(User $user): bool
    {
        return $user->isModerator();
    }

    /**
     * Update an article (only moderator).
     */
    public function update(User $user, Article $article): bool
    {
        return $user->isModerator();
    }

    /**
     * Delete an article (only moderator).
     */
    public function delete(User $user, Article $article): bool
    {
        return $user->isModerator();
    }
}
