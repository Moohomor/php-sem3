<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_reader_can_add_comment_but_author_name_is_required(): void
    {
        $reader = User::factory()->create(['role_id' => 2]);
        $article = Article::factory()->create();

        $this->actingAs($reader)
            ->post(route('comments.store'), [
                'article_id' => $article->id,
                'author' => 'Читатель',
                'content' => 'Интересная новость!',
            ])
            ->assertRedirect(route('news.show', $article->id));

        $this->assertDatabaseHas('comments', [
            'article_id' => $article->id,
            'user_id' => $reader->id,
            'author' => 'Читатель',
            'content' => 'Интересная новость!',
        ]);
    }

    public function test_reader_cannot_edit_or_delete_someone_elses_comment(): void
    {
        $reader1 = User::factory()->create(['role_id' => 2]);
        $reader2 = User::factory()->create(['role_id' => 2]);
        $article = Article::factory()->create();
        $comment = Comment::factory()->create([
            'article_id' => $article->id,
            'user_id' => $reader1->id,
        ]);

        $this->actingAs($reader2)
            ->get(route('comments.edit', $comment))
            ->assertForbidden();

        $this->actingAs($reader2)
            ->delete(route('comments.destroy', $comment))
            ->assertForbidden();

        $this->assertDatabaseHas('comments', ['id' => $comment->id]);
    }

    public function test_comment_author_can_edit_and_delete_own_comment(): void
    {
        $reader = User::factory()->create(['role_id' => 2]);
        $article = Article::factory()->create();
        $comment = Comment::factory()->create([
            'article_id' => $article->id,
            'user_id' => $reader->id,
        ]);

        $this->actingAs($reader)
            ->put(route('comments.update', $comment), ['content' => 'Исправленный текст'])
            ->assertRedirect(route('news.show', $article->id));

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Исправленный текст',
        ]);

        $this->actingAs($reader)
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('news.show', $article->id));

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }
}
