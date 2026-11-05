<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Notifications\Unread;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * ЛР12: уведомления читателям о новой статье, счётчик в навигации
 * и отметка уведомления прочитанным при переходе к статье.
 */
class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_notification_uses_database_channel_and_to_database_method(): void
    {
        $article = Article::factory()->create(['title' => 'Новая статья для уведомления']);
        $notification = new Unread($article);
        $reader = User::factory()->reader()->create();

        $this->assertSame(['database'], $notification->via($reader));
        $this->assertSame([
            'article_id' => $article->id,
            'article_title' => 'Новая статья для уведомления',
            'message' => 'Опубликована новая статья: Новая статья для уведомления',
        ], $notification->toDatabase($reader));
    }

    public function test_article_creation_notifies_readers_except_current_user(): void
    {
        $moderator = User::factory()->moderator()->create();
        $reader1 = User::factory()->reader()->create();
        $reader2 = User::factory()->reader()->create();

        $this->actingAs($moderator)
            ->post(route('news.store'), [
                'title' => 'Свежая новость',
                'content' => 'Текст новости',
            ])
            ->assertRedirect();

        $article = Article::where('title', 'Свежая новость')->firstOrFail();

        $this->assertSame(1, $reader1->notifications()->count());
        $this->assertSame(1, $reader2->notifications()->count());
        $this->assertSame(0, $moderator->notifications()->count());

        $data = $reader1->notifications()->first()->data;

        $this->assertSame($article->id, $data['article_id']);
        $this->assertSame('Свежая новость', $data['article_title']);
    }

    public function test_navigation_shows_unread_count_and_titles(): void
    {
        $reader = User::factory()->reader()->create();
        $article = Article::factory()->create(['title' => 'Заголовок в выпадающем списке']);

        Notification::send($reader, new Unread($article));

        $response = $this->actingAs($reader)->get(route('news'));

        $response->assertOk()
            ->assertSee('Уведомления')
            ->assertSee('Заголовок в выпадающем списке')
            ->assertSee('notification-badge', false);
    }

    public function test_clicking_notification_marks_it_read_and_opens_article(): void
    {
        $reader = User::factory()->reader()->create();
        $article = Article::factory()->create();

        Notification::send($reader, new Unread($article));

        $notification = $reader->notifications()->firstOrFail();
        $this->assertNull($notification->read_at);

        $this->actingAs($reader)
            ->get(route('notifications.read', $notification->id))
            ->assertRedirect(route('news.show', $article->id));

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertSame(0, $reader->unreadNotifications()->count());
    }

    public function test_user_cannot_mark_someone_elses_notification_read(): void
    {
        $owner = User::factory()->reader()->create();
        $stranger = User::factory()->reader()->create();
        $article = Article::factory()->create();

        Notification::send($owner, new Unread($article));
        $notification = $owner->notifications()->firstOrFail();

        $this->actingAs($stranger)
            ->get(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }
}
