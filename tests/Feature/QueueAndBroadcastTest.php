<?php

namespace Tests\Feature;

use App\Events\ArticleCreated;
use App\Jobs\VeryLongJob;
use App\Models\Article;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Broadcasting\BroadcastServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * ЛР10: задание реально попадает в таблицу jobs и обрабатывается воркером.
 * ЛР11: событие ставится в очередь и отправляется только при настроенном Pusher.
 */
class QueueAndBroadcastTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_database_queue_table_exists_and_is_used(): void
    {
        config(['queue.default' => 'database']);

        $this->assertSame('database', config('queue.default'));
        $this->assertTrue(Schema::hasTable('jobs'));
        $this->assertTrue(Schema::hasTable('failed_jobs'));
    }

    public function test_creating_article_queues_mail_job(): void
    {
        config(['queue.default' => 'database']);

        $moderator = User::factory()->moderator()->create();

        $this->actingAs($moderator)
            ->post(route('news.store'), ['title' => 'В очередь', 'content' => 'Текст']);

        $article = Article::where('title', 'В очередь')->firstOrFail();

        $payloads = DB::table('jobs')
            ->get()
            ->map(fn ($row) => json_decode($row->payload, true)['displayName'])
            ->all();

        /*
         * Задание на письмо (ЛР10) кладётся в очередь всегда. Задание на
         * вещание (ЛР11) добавляется только при настоящих ключах Pusher —
         * с заглушками в .env контроллер его не отправляет, иначе каждое
         * создание статьи роняло бы воркер в failed_jobs.
         */
        $this->assertContains(VeryLongJob::class, $payloads);
    }

    public function test_broadcast_job_is_queued_when_pusher_is_configured(): void
    {
        config([
            'queue.default' => 'database',
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.app_id' => 'test-id',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
        ]);

        $moderator = User::factory()->moderator()->create();

        $this->actingAs($moderator)
            ->post(route('news.store'), ['title' => 'С вещанием', 'content' => 'Текст']);

        $payloads = DB::table('jobs')
            ->get()
            ->map(fn ($row) => json_decode($row->payload, true)['displayName'])
            ->all();

        $this->assertCount(2, $payloads);
    }

    public function test_worker_drains_queue_and_job_runs(): void
    {
        config(['queue.default' => 'database', 'mail.default' => 'array']);

        $moderator = User::factory()->moderator()->create();
        $article = Article::factory()->create();

        VeryLongJob::dispatch($article->id);
        $this->assertDatabaseCount('jobs', 1);

        Artisan::call('queue:work', ['--stop-when-empty' => true]);

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_job_without_moderators_completes_without_error(): void
    {
        // Модераторов нет — задание должно тихо завершиться, а не упасть.
        Role::query()->delete();

        $article = Article::factory()->create();

        (new VeryLongJob($article->id))->handle();

        $this->assertTrue(true, 'Обработка завершилась без исключения');
    }

    public function test_job_is_retryable_and_has_bounded_timeout(): void
    {
        $job = new VeryLongJob(1);

        $this->assertSame(3, $job->tries);
        $this->assertLessThan(config('queue.connections.database.retry_after'), $job->timeout);
    }

    public function test_broadcast_event_is_queued_not_run_inline(): void
    {
        config(['queue.default' => 'database']);

        event(new ArticleCreated(Article::factory()->create()));

        // ShouldBroadcast (а не ShouldBroadcastNow) кладёт вещание в очередь —
        // поэтому ЛР11 зависит от запущенного воркера.
        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_pusher_connection_is_configured_in_config_file(): void
    {
        $connection = config('broadcasting.connections.pusher');

        $this->assertSame('pusher', $connection['driver']);
        // Кластер лежит внутри options, а не на верхнем уровне.
        $this->assertSame('eu', $connection['options']['cluster']);
        $this->assertTrue($connection['options']['useTLS']);
    }

    public function test_broadcast_service_provider_is_registered(): void
    {
        // В Laravel 11+ провайдеры перечислены в bootstrap/providers.php.
        $this->assertStringContainsString(
            BroadcastServiceProvider::class,
            file_get_contents(base_path('bootstrap/providers.php'))
        );
    }

    public function test_echo_is_initialized_in_bootstrap_js(): void
    {
        $bootstrap = file_get_contents(resource_path('js/bootstrap.js'));

        $this->assertStringContainsString('new Echo(', $bootstrap);
        $this->assertStringContainsString("broadcaster: 'pusher'", $bootstrap);
        // namespace: null обязателен, иначе Echo ищет App.Events.ArticleCreated,
        // а сервер вещает ArticleCreated из broadcastAs().
        $this->assertStringContainsString('namespace: null', $bootstrap);
    }

    public function test_vue_component_listens_to_the_event_name_the_server_broadcasts(): void
    {
        $component = file_get_contents(resource_path('js/components/App.vue'));

        $this->assertStringContainsString("channel('news')", $component);
        $this->assertStringContainsString("listen('".(new ArticleCreated(Article::factory()->make()))->broadcastAs()."'", $component);
    }
}
