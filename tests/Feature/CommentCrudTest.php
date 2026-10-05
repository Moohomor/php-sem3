<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ДЗ3/ДЗ4: CRUD комментариев, связи с Article/User, каскадное удаление,
 * права автора и модератора.
 */
class CommentCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_relationships_between_article_and_comment(): void
    {
        $user = User::factory()->reader()->create();
        $article = Article::factory()->create();

        $comment = Comment::factory()->create([
            'article_id' => $article->id,
            'user_id' => $user->id,
        ]);

        $this->assertTrue($article->comments->contains($comment));
        $this->assertTrue($user->comments->contains($comment));
        $this->assertTrue($comment->article->is($article));
        $this->assertTrue($comment->user->is($user));
    }

    public function test_full_crud_is_available(): void
    {
        $reader = User::factory()->reader()->create();
        $article = Article::factory()->create();

        // create
        $this->actingAs($reader)->get(route('comments.create'))->assertOk();

        // store
        $this->actingAs($reader)
            ->post(route('comments.store'), [
                'article_id' => $article->id,
                'content' => 'Текст комментария',
            ])
            ->assertRedirect(route('news.show', $article->id));

        $comment = Comment::firstOrFail();

        // show
        $this->actingAs($reader)->get(route('comments.show', $comment))->assertOk();

        // edit + update
        $this->actingAs($reader)->get(route('comments.edit', $comment))->assertOk();

        $this->actingAs($reader)
            ->put(route('comments.update', $comment), ['content' => 'Изменённый текст'])
            ->assertRedirect(route('news.show', $article->id));

        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'content' => 'Изменённый текст']);

        // destroy
        $this->actingAs($reader)
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('news.show', $article->id));

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_comment_requires_content_and_valid_article(): void
    {
        $reader = User::factory()->reader()->create();

        $this->actingAs($reader)
            ->post(route('comments.store'), ['article_id' => 999999, 'content' => ''])
            ->assertSessionHasErrors(['article_id', 'content']);
    }

    public function test_author_name_taken_from_authenticated_user(): void
    {
        $reader = User::factory()->reader()->create(['name' => 'Пётр Петров']);

        $this->actingAs($reader)->post(route('comments.store'), [
            'article_id' => Article::factory()->create()->id,
            'content' => 'Комментарий',
        ]);

        $this->assertDatabaseHas('comments', [
            'author' => 'Пётр Петров',
            'user_id' => $reader->id,
        ]);
    }

    public function test_comments_are_deleted_when_article_is_deleted(): void
    {
        $moderator = User::factory()->moderator()->create();
        $article = Article::factory()->create();

        Comment::factory(3)->create(['article_id' => $article->id]);

        $this->assertDatabaseCount('comments', 3);

        $this->actingAs($moderator)
            ->delete(route('news.destroy', $article))
            ->assertRedirect(route('news'));

        $this->assertDatabaseMissing('articles', ['id' => $article->id]);
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_moderator_can_edit_and_delete_any_comment(): void
    {
        $moderator = User::factory()->moderator()->create();
        $comment = Comment::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->actingAs($moderator)->get(route('comments.edit', $comment))->assertOk();

        $this->actingAs($moderator)
            ->put(route('comments.update', $comment), ['content' => 'Правка модератора'])
            ->assertRedirect();

        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'content' => 'Правка модератора']);

        $this->actingAs($moderator)
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect();

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_moderation_list_only_shows_unmoderated_comments(): void
    {
        $moderator = User::factory()->moderator()->create();

        $approved = Comment::factory()->moderated()->create();
        $pending = Comment::factory()->unmoderated()->create();

        $response = $this->actingAs($moderator)->get(route('comments.moderation'));

        $response->assertOk()
            ->assertSee($pending->content)
            ->assertDontSee($approved->content);
    }

    public function test_index_shows_only_moderated_comments(): void
    {
        $reader = User::factory()->reader()->create();

        $approved = Comment::factory()->moderated()->create();
        $pending = Comment::factory()->unmoderated()->create();

        $this->actingAs($reader)
            ->get(route('comments.index'))
            ->assertOk()
            ->assertSee($approved->content)
            ->assertDontSee($pending->content);
    }
}
