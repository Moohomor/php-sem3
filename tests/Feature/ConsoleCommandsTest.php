<?php

namespace Tests\Feature;

use App\Jobs\VeryLongJob;
use App\Models\Article;
use App\Models\Comment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Команды artisan для манипуляций с БД (демонстрация ролей, очереди, почты).
 */
class ConsoleCommandsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_user_make_creates_moderator(): void
    {
        $this->artisan('user:make', [
            'email' => 'boss@example.com',
            '--role' => 'moderator',
            '--password' => 'secret123',
        ])->assertSuccessful();

        $user = User::where('email', 'boss@example.com')->firstOrFail();

        $this->assertTrue($user->isModerator());
        $this->assertFalse($user->isReader());
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_user_make_creates_reader(): void
    {
        $this->artisan('user:make', [
            'email' => 'reader@example.com',
            '--role' => 'reader',
        ])->assertSuccessful();

        $user = User::where('email', 'reader@example.com')->firstOrFail();

        $this->assertTrue($user->isReader());
        $this->assertFalse($user->isModerator());
    }

    public function test_user_make_updates_existing_user_role(): void
    {
        $user = User::factory()->reader()->create(['email' => 'switch@example.com']);

        $this->artisan('user:make', [
            'email' => 'switch@example.com',
            '--role' => 'moderator',
        ])->assertSuccessful();

        $this->assertTrue($user->fresh()->isModerator());
        $this->assertFalse($user->fresh()->isReader());
    }

    public function test_user_make_rejects_unknown_role(): void
    {
        $this->artisan('user:make', [
            'email' => 'x@example.com',
            '--role' => 'admin',
        ])->assertFailed();
    }

    public function test_user_make_rejects_invalid_email(): void
    {
        $this->artisan('user:make', ['email' => 'не-email'])->assertFailed();
    }

    public function test_user_make_can_show_token(): void
    {
        $this->artisan('user:make', [
            'email' => 'api@example.com',
            '--show-token' => true,
        ])->assertSuccessful();

        $user = User::where('email', 'api@example.com')->firstOrFail();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertSame('cli-token', $user->tokens()->first()->name);
    }

    public function test_user_password_resets_password(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->artisan('user:password', [
            'email' => 'reset@example.com',
            '--password' => 'newpass1',
        ])->assertSuccessful();

        $this->assertTrue(Hash::check('newpass1', $user->fresh()->password));
    }

    public function test_user_password_fails_for_unknown_email(): void
    {
        $this->artisan('user:password', ['email' => 'nobody@example.com'])->assertFailed();
    }

    public function test_list_commands_do_not_fail(): void
    {
        User::factory()->moderator()->create();

        $this->artisan('user:list')->assertSuccessful();
        $this->artisan('roles:list')->assertSuccessful();
        $this->artisan('tokens:list')->assertSuccessful();
        $this->artisan('queue:status')->assertSuccessful();
        $this->artisan('doctor')->assertSuccessful();
    }

    public function test_queue_status_reports_waiting_jobs(): void
    {
        // В тестах phpunit.xml ставит QUEUE_CONNECTION=sync — переключаем на database,
        // иначе задания выполняются немедленно и таблица jobs остаётся пустой.
        config(['queue.default' => 'database']);

        $article = Article::factory()->create();

        VeryLongJob::dispatch($article->id);

        $this->assertDatabaseCount('jobs', 1);

        $this->artisan('queue:status')->assertSuccessful();

        Artisan::call('queue:work', ['--stop-when-empty' => true]);

        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_demo_data_creates_roles_users_articles_and_comments(): void
    {
        $this->artisan('demo:data', [
            '--articles' => 3,
            '--moderated' => 2,
            '--pending' => 2,
        ])->assertSuccessful();

        $this->assertGreaterThanOrEqual(3, Article::count());
        $this->assertSame(4, Comment::count());
        $this->assertSame(2, Comment::moderated()->count());
        $this->assertSame(2, Comment::unmoderated()->count());

        $this->assertTrue(User::where('email', 'moderator@example.com')->firstOrFail()->isModerator());
        $this->assertTrue(User::where('email', 'test@example.com')->firstOrFail()->isReader());

        // Автор комментария совпадает с именем привязанного пользователя.
        foreach (Comment::with('user')->get() as $comment) {
            $this->assertSame($comment->user?->name, $comment->author);
        }
    }

    public function test_demo_data_does_not_duplicate_users(): void
    {
        $this->artisan('demo:data', ['--articles' => 1, '--moderated' => 1, '--pending' => 1])->assertSuccessful();
        $this->artisan('demo:data', ['--articles' => 1, '--moderated' => 1, '--pending' => 1])->assertSuccessful();

        $this->assertSame(1, User::where('email', 'moderator@example.com')->count());
        $this->assertSame(1, User::where('email', 'test@example.com')->count());
    }

    public function test_doctor_reports_missing_pusher_keys(): void
    {
        config(['broadcasting.connections.pusher.key' => 'your-pusher-app-key']);

        $this->artisan('doctor')->assertSuccessful();
    }

    public function test_broadcast_check_dispatches_event_when_configured(): void
    {
        config([
            'broadcasting.default' => 'log',
        ]);

        $article = Article::factory()->create();

        $this->artisan('broadcast:check', ['--dispatch' => $article->id])->assertSuccessful();
    }

    public function test_broadcast_check_fails_without_article(): void
    {
        $this->artisan('broadcast:check', ['--dispatch' => 999999])->assertFailed();
    }

    public function test_mail_check_without_recipients_only_prints_config(): void
    {
        $this->artisan('mail:check')->assertSuccessful();
    }

    public function test_mail_check_fails_for_unknown_article(): void
    {
        $this->artisan('mail:check', ['--to' => 'x@example.com', '--article' => 999999])
            ->assertFailed();
    }

    public function test_smtp_diagnostics_reports_mailer_settings(): void
    {
        $diagnostics = VeryLongJob::smtpDiagnostics();

        foreach (['MAIL_PASSWORD', 'MAIL_USERNAME', 'MAIL_SCHEME', 'MAIL_HOST', 'MAIL_PORT'] as $key) {
            $this->assertArrayHasKey($key, $diagnostics);
        }
    }

    public function test_roles_are_created_before_users_in_seeder(): void
    {
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(2, Role::count());
        $this->assertTrue(User::where('email', 'moderator@example.com')->firstOrFail()->isModerator());
    }

    public function test_seeder_is_idempotent(): void
    {
        // Повторный make seed не должен падать на уникальном users.email.
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(1, User::where('email', 'moderator@example.com')->count());
        $this->assertSame(1, User::where('email', 'test@example.com')->count());
        $this->assertSame(2, Role::count());
    }

    public function test_makefile_and_console_commands_are_documented(): void
    {
        $makefile = file_get_contents(base_path('Makefile'));

        foreach ([
            'migrate', 'seed', 'migrate-fresh', 'user', 'moderator', 'reader',
            'queue-work', 'queue-status', 'mail-check', 'broadcast-check',
            'doctor', 'build', 'test',
        ] as $target) {
            $this->assertMatchesRegularExpression(
                '/^'.preg_quote($target, '/').':/m',
                $makefile,
                "В Makefile нет цели {$target}"
            );
        }
    }

    public function test_artisan_closure_command_still_works(): void
    {
        $this->assertSame(0, Artisan::call('inspire'));
    }
}
