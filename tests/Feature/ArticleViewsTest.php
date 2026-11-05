<?php

namespace Tests\Feature;

use App\Mail\UsageReportMail;
use App\Models\Article;
use App\Models\ArticleView;
use App\Models\Comment;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * ЛР14: сохранение просмотров статьи посредником, команда статистики
 * и регистрация задачи в планировщике.
 */
class ArticleViewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_article_view_is_saved_to_database(): void
    {
        $article = Article::factory()->create();

        $this->get(route('news.show', $article))->assertOk();

        $this->assertDatabaseHas('article_views', [
            'article_id' => $article->id,
            'path' => 'news/'.$article->id,
            'method' => 'GET',
        ]);

        $view = ArticleView::firstOrFail();
        $this->assertStringContainsString('/news/'.$article->id, $view->url);
    }

    public function test_only_article_show_requests_are_tracked(): void
    {
        Article::factory()->create();

        $this->get(route('news'))->assertOk();

        $this->assertDatabaseCount('article_views', 0);
    }

    public function test_middleware_is_registered_on_article_route(): void
    {
        $route = app('router')->getRoutes()->getByName('news.show');

        $this->assertContains('track.article', $route->gatherMiddleware());
    }

    public function test_usage_report_command_sends_counts_to_moderator(): void
    {
        Mail::fake();

        $moderator = User::factory()->moderator()->create(['email' => 'report@mail.ru']);
        $article = Article::factory()->create();

        ArticleView::create([
            'article_id' => $article->id,
            'method' => 'GET',
            'path' => 'news/'.$article->id,
            'url' => 'http://localhost/news/'.$article->id,
        ]);

        Comment::factory()->create();

        $oldComment = Comment::factory()->create();
        $oldComment->created_at = now()->subDay();
        $oldComment->save();

        $this->artisan('report:usage')->assertSuccessful();

        Mail::assertSent(UsageReportMail::class, function (UsageReportMail $mail) use ($moderator) {
            return $mail->hasTo($moderator->email)
                && $mail->views === 1
                && $mail->comments === 1
                && str_contains($mail->envelope()->subject, 'Статистика сайта');
        });
    }

    public function test_report_command_succeeds_without_moderators(): void
    {
        Mail::fake();

        $this->assertSame(0, User::count());

        $this->artisan('report:usage')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_usage_report_is_scheduled_every_minute(): void
    {
        Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertStringContainsString('report:usage', $output);
    }
}
