<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            /*
             * Автора берём из фабрики пользователей с ролью «читатель», иначе
             * в базе появляются пользователи без роли (а значит, без прав)
             * и Comment.author расходится с Comment.user->name.
             */
            'user_id' => User::factory()->reader(),
            'content' => fake()->paragraph(),
            'is_moderated' => false,
        ];
    }

    /**
     * Проставляет автора из связанного пользователя после создания комментария.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Comment $comment) {
            $comment->author = $comment->user?->name ?? $comment->author;
        });
    }

    /**
     * Комментарий, прошедший модерацию (ЛР9) — сразу виден на странице статьи.
     */
    public function moderated(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_moderated' => true,
        ]);
    }

    /**
     * Комментарий, ожидающий модерации.
     */
    public function unmoderated(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_moderated' => false,
        ]);
    }
}
