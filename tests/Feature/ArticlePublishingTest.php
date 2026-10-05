<?php

namespace Tests\Feature;

use App\Events\ArticleCreated;
use App\Jobs\VeryLongJob;
use App\Mail\NewArticleMail;
use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * ЛР8: рассылка модератору при добавлении статьи.
 * ЛР10: отправка письма вынесена в очередь (VeryLongJob).
 * ЛР11: событие о новой статье для push-уведомлений.
 */
class ArticlePublishingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_mail_is_dispatched_to_queue_on_article_create(): void
    {
        Queue::fake();

        $moderator = User::factory()->moderator()->create();

        $this->actingAs($moderator)
            ->post(route('news.store'), [
                'title' => 'Очередь',
                'content' => 'Проверка постановки в очередь',
            ])
            ->assertRedirect();

        $article = Article::where('title', 'Очередь')->firstOrFail();

        Queue::assertPushed(VeryLongJob::class, fn (VeryLongJob $job) => $job->articleId === $article->id);
    }

    public function test_job_sends_mail_to_all_moderators(): void
    {
        Mail::fake();

        /* Настоящие домены: example.com зарезервирован (RFC 2606) и
           отсеивается как недоставляемый — на нём проверять доставку бессмысленно. */
        $moderator1 = User::factory()->moderator()->create(['email' => 'mod1@mail.ru']);
        $moderator2 = User::factory()->moderator()->create(['email' => 'mod2@mail.ru']);
        $reader = User::factory()->reader()->create(['email' => 'reader@mail.ru']);

        $article = Article::factory()->create(['title' => 'Для модераторов']);

        (new VeryLongJob($article->id))->handle();

        Mail::assertSent(NewArticleMail::class, fn (NewArticleMail $mail) => $mail->hasTo($moderator1->email));
        Mail::assertSent(NewArticleMail::class, fn (NewArticleMail $mail) => $mail->hasTo($moderator2->email));
        Mail::assertNotSent(NewArticleMail::class, fn (NewArticleMail $mail) => $mail->hasTo($reader->email));
    }

    public function test_undeliverable_demo_address_is_skipped_and_does_not_block_others(): void
    {
        Mail::fake();

        /* Сидер оставляет демонстрационные адреса вида moderator@example.com.
           Почтовый сервер отвечает на них 550 и отклоняет письмо целиком,
           поэтому такие получатели не должны мешать доставке остальным. */
        $demo = User::factory()->moderator()->create(['email' => 'moderator@example.com']);
        $real = User::factory()->moderator()->create(['email' => 'real.address@mail.ru']);

        $article = Article::factory()->create();

        (new VeryLongJob($article->id))->handle();

        Mail::assertNotSent(NewArticleMail::class, fn (NewArticleMail $mail) => $mail->hasTo($demo->email));
        Mail::assertSent(NewArticleMail::class, fn (NewArticleMail $mail) => $mail->hasTo($real->email));
    }

    public function test_job_finishes_quietly_when_all_addresses_undeliverable(): void
    {
        Mail::fake();

        User::factory()->moderator()->create(['email' => 'moderator@example.com']);

        $article = Article::factory()->create();

        (new VeryLongJob($article->id))->handle();

        Mail::assertNothingSent();
    }

    public function test_mail_is_sent_once_per_recipient(): void
    {
        Mail::fake();

        User::factory()->moderator()->create(['email' => 'first@mail.ru']);
        User::factory()->moderator()->create(['email' => 'second@mail.ru']);

        $article = Article::factory()->create();

        (new VeryLongJob($article->id))->handle();

        /* Каждому модератору отдельное письмо: SMTP отклоняет всё сразу,
           если в одном письме есть недоставляемый получатель. */
        Mail::assertSent(NewArticleMail::class, 2);
    }

    public function test_job_does_nothing_when_article_is_missing(): void
    {
        Mail::fake();

        User::factory()->moderator()->create();

        (new VeryLongJob(999999))->handle();

        Mail::assertNothingSent();
    }

    public function test_mail_contains_article_title_and_content(): void
    {
        $article = Article::factory()->create([
            'title' => 'Заголовок письма',
            'content' => 'Тело письма',
        ]);

        // Получателей задаёт вызывающий код (Mail::to(...)), а не сам Mailable.
        $mail = (new NewArticleMail($article))->to('mod@example.com');

        $this->assertTrue($mail->hasTo('mod@example.com'));
        $this->assertSame('Новая статья: Заголовок письма', $mail->envelope()->subject);
        $this->assertSame('emails.article-notice', $mail->content()->view);
        $this->assertTrue($mail->content()->with['article']->is($article));
    }

    public function test_job_timeout_is_lower_than_queue_retry_after(): void
    {
        $job = new VeryLongJob(1);
        $retryAfter = config('queue.connections.database.retry_after');

        $this->assertLessThan(
            $retryAfter,
            $job->timeout,
            'timeout задания должен быть меньше retry_after, иначе воркер перезаберёт задание'
        );
    }

    public function test_event_is_broadcast_with_article_payload(): void
    {
        $article = Article::factory()->create([
            'id' => 7,
            'title' => 'Пуш-уведомление',
        ]);

        $event = new ArticleCreated($article);

        $this->assertSame('news', $event->broadcastOn()->name);
        $this->assertSame('ArticleCreated', $event->broadcastAs());

        $payload = $event->broadcastWith();

        $this->assertSame(7, $payload['article']['id']);
        $this->assertSame('Пуш-уведомление', $payload['article']['title']);
    }

    public function test_event_uses_public_channel_not_private(): void
    {
        $event = new ArticleCreated(Article::factory()->create());

        $this->assertInstanceOf(
            Channel::class,
            $event->broadcastOn()
        );

        $this->assertNotInstanceOf(
            PrivateChannel::class,
            $event->broadcastOn()
        );
    }

    public function test_creating_article_publishes_event_when_pusher_is_configured(): void
    {
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher' => [
                'driver' => 'pusher',
                'key' => 'test-key',
                'secret' => 'test-secret',
                'app_id' => 'test-id',
                'options' => [],
            ],
        ]);

        Event::fake([ArticleCreated::class]);

        $moderator = User::factory()->moderator()->create();

        $this->actingAs($moderator)->post(route('news.store'), [
            'title' => 'Событие',
            'content' => 'Проверка события',
        ]);

        Event::assertDispatched(ArticleCreated::class);
    }

    public function test_event_is_not_dispatched_when_pusher_uses_placeholder_keys(): void
    {
        /*
         * В .env по умолчанию стоят заглушки your-pusher-app-key. Отправлять
         * событие с ними бессмысленно: Pusher ответит ошибкой, и задание уйдёт
         * в failed_jobs прямо во время демонстрации.
         */
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.key' => 'your-pusher-app-key',
            'broadcasting.connections.pusher.secret' => 'your-pusher-app-secret',
            'broadcasting.connections.pusher.app_id' => 'your-pusher-app-id',
        ]);

        Event::fake([ArticleCreated::class]);

        $moderator = User::factory()->moderator()->create();

        $this->actingAs($moderator)->post(route('news.store'), [
            'title' => 'Без вещания',
            'content' => 'Проверка защиты от заглушек',
        ])->assertRedirect();

        // Статья при этом создаётся — блокируем только вещание.
        $this->assertDatabaseHas('articles', ['title' => 'Без вещания']);
        Event::assertNotDispatched(ArticleCreated::class);
    }

    public function test_article_index_shows_comment_counter(): void
    {
        $article = Article::factory()->create();

        Comment::factory(2)->moderated()->create(['article_id' => $article->id]);
        Comment::factory(1)->unmoderated()->create(['article_id' => $article->id]);

        // Счётчик показывает только прошедшие модерацию комментарии.
        $this->get(route('news'))
            ->assertOk()
            ->assertSee('комментариев: 2', false);
    }

    public function test_pagination_is_present_on_article_list(): void
    {
        Article::factory(7)->create();

        $response = $this->get(route('news'));

        $response->assertOk();

        // paginate(5) — значит на первой странице 5 карточек и есть ссылка на вторую.
        $this->assertCount(5, $response->viewData('articles')->items());
        $this->assertSame(7, $response->viewData('articles')->total());
    }
}
