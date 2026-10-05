<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ДЗ4: через шлюзы проверяем права —
 * читатель может добавить комментарий, автор может его править и удалить,
 * чужой комментарий трогать нельзя.
 */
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
        $reader = User::factory()->reader()->create();
        $article = Article::factory()->create();

        $this->actingAs($reader)
            ->post(route('comments.store'), [
                'article_id' => $article->id,
                'content' => 'Интересная новость!',
            ])
            ->assertRedirect(route('news.show', $article->id));

        $this->assertDatabaseHas('comments', [
            'article_id' => $article->id,
            'user_id' => $reader->id,
            'author' => $reader->name,
            'content' => 'Интересная новость!',
        ]);
    }

    public function test_guest_cannot_add_comment(): void
    {
        $article = Article::factory()->create();

        $this->post(route('comments.store'), [
            'article_id' => $article->id,
            'content' => 'От гостя',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('comments', ['content' => 'От гостя']);
    }

    public function test_reader_cannot_edit_or_delete_someone_elses_comment(): void
    {
        $reader1 = User::factory()->reader()->create();
        $reader2 = User::factory()->reader()->create();
        $article = Article::factory()->create();
        $comment = Comment::factory()->create([
            'article_id' => $article->id,
            'user_id' => $reader1->id,
        ]);

        $this->actingAs($reader2)
            ->get(route('comments.edit', $comment))
            ->assertForbidden();

        $this->actingAs($reader2)
            ->put(route('comments.update', $comment), ['content' => 'Взлом'])
            ->assertForbidden();

        $this->actingAs($reader2)
            ->delete(route('comments.destroy', $comment))
            ->assertForbidden();

        $this->actingAs($reader2)
            ->get(route('comments.show', $comment))
            ->assertForbidden();

        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'content' => $comment->content]);
    }

    public function test_comment_author_can_edit_and_delete_own_comment(): void
    {
        $reader = User::factory()->reader()->create();
        $article = Article::factory()->create();
        $comment = Comment::factory()->create([
            'article_id' => $article->id,
            'user_id' => $reader->id,
        ]);

        $this->actingAs($reader)
            ->get(route('comments.show', $comment))
            ->assertOk();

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

    public function test_update_requires_content(): void
    {
        $reader = User::factory()->reader()->create();
        $comment = Comment::factory()->create(['user_id' => $reader->id]);

        $this->actingAs($reader)
            ->put(route('comments.update', $comment), ['content' => ''])
            ->assertSessionHasErrors('content');
    }

    public function test_interface_is_visible_only_for_author_and_moderator(): void
    {
        $author = User::factory()->reader()->create();
        $stranger = User::factory()->reader()->create();
        $moderator = User::factory()->moderator()->create();

        $article = Article::factory()->create();
        $comment = Comment::factory()->moderated()->create([
            'article_id' => $article->id,
            'user_id' => $author->id,
        ]);

        // Автор видит кнопки правки.
        $this->actingAs($author)
            ->get(route('news.show', $article->id))
            ->assertSee(route('comments.edit', $comment), false);

        // Чужак — не видит.
        $this->actingAs($stranger)
            ->get(route('news.show', $article->id))
            ->assertDontSee(route('comments.edit', $comment), false);

        // Модератор — видит.
        $this->actingAs($moderator)
            ->get(route('news.show', $article->id))
            ->assertSee(route('comments.edit', $comment), false);
    }
}
