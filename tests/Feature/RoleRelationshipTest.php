<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * ЛР7: отношения многие-ко-многим users <-> roles через role_user,
 * плюс шлюз (Gate::before) и поведение isModerator/isReader.
 */
class RoleRelationshipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_role_seeder_creates_both_roles(): void
    {
        $this->assertDatabaseHas('roles', ['slug' => 'moderator']);
        $this->assertDatabaseHas('roles', ['slug' => 'reader']);
    }

    public function test_user_and_role_are_related_through_pivot_table(): void
    {
        $user = User::factory()->create();
        $moderator = Role::where('slug', 'moderator')->first();

        $user->roles()->attach($moderator->id);

        $this->assertDatabaseHas('role_user', [
            'user_id' => $user->id,
            'role_id' => $moderator->id,
        ]);

        $this->assertTrue($user->fresh()->isModerator());
        $this->assertFalse($user->fresh()->isReader());
    }

    public function test_role_can_be_accessed_from_the_other_side(): void
    {
        $user = User::factory()->moderator()->create();

        $moderators = Role::where('slug', 'moderator')->first()->users;

        $this->assertTrue($moderators->contains('id', $user->id));
    }

    public function test_user_can_have_several_roles(): void
    {
        $user = User::factory()->create();
        $user->roles()->sync(Role::pluck('id'));

        $this->assertCount(2, $user->fresh()->roles);
        $this->assertTrue($user->fresh()->isModerator());
        $this->assertTrue($user->fresh()->isReader());
    }

    public function test_gate_before_hook_lets_moderator_bypass_every_check(): void
    {
        $moderator = User::factory()->moderator()->create();
        $reader = User::factory()->reader()->create();
        $article = Article::factory()->create();

        // Политика ArticlePolicy запрещает update всем, кроме модератора.
        $this->assertTrue(Gate::forUser($moderator)->allows('update', $article));
        $this->assertFalse(Gate::forUser($reader)->allows('update', $article));

        // Хук before должен пропускать модератора и для произвольной способности.
        $this->assertTrue(Gate::forUser($moderator)->allows('любая-способность'));
    }

    public function test_reader_cannot_open_moderation_pages(): void
    {
        $reader = User::factory()->reader()->create();

        $this->actingAs($reader)
            ->get(route('comments.moderation'))
            ->assertForbidden();

        $this->actingAs($reader)
            ->get(route('news.create'))
            ->assertForbidden();
    }

    public function test_moderator_can_open_moderation_pages(): void
    {
        $moderator = User::factory()->moderator()->create();

        $this->actingAs($moderator)
            ->get(route('comments.moderation'))
            ->assertOk();

        $this->actingAs($moderator)
            ->get(route('news.create'))
            ->assertOk();
    }

    public function test_new_comment_from_reader_is_hidden_until_moderated(): void
    {
        $reader = User::factory()->reader()->create();
        $article = Article::factory()->create();

        $this->actingAs($reader)
            ->post(route('comments.store'), [
                'article_id' => $article->id,
                'content' => 'Ещё не опубликован',
            ]);

        $comment = Comment::where('content', 'Ещё не опубликован')->firstOrFail();

        $this->assertFalse($comment->is_moderated);
        $this->assertDatabaseMissing('comments', [
            'id' => $comment->id,
            'is_moderated' => true,
        ]);

        $this->actingAs(User::factory()->moderator()->create())
            ->post(route('comments.approve', $comment))
            ->assertRedirect(route('comments.moderation'));

        $this->assertTrue($comment->fresh()->is_moderated);
    }

    public function test_moderator_can_reject_comment(): void
    {
        $comment = Comment::factory()->unmoderated()->create();

        $this->actingAs(User::factory()->moderator()->create())
            ->post(route('comments.reject', $comment))
            ->assertRedirect(route('comments.moderation'));

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }
}
