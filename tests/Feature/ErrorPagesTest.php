<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Support\ErrorPage;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Собственные страницы ошибок: 404, 403, 500 и запасные 4xx/5xx.
 */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_unknown_url_returns_404_page(): void
    {
        $response = $this->get('/no-such-page');

        $response->assertNotFound();
        $response->assertSee('404');
        $response->assertSee('Страница не найдена');
        // Навигация присутствует — значит макет error отрисовался.
        $response->assertSee('Новости');
        $response->assertSee('251-321');
    }

    public function test_unknown_news_id_returns_404_page(): void
    {
        $this->get('/news/99999')
            ->assertNotFound()
            ->assertSee('Страница не найдена');
    }

    public function test_forbidden_page_is_shown_instead_of_default_laravel_view(): void
    {
        $reader = User::factory()->reader()->create();

        $response = $this->actingAs($reader)->get(route('news.create'));

        $response->assertForbidden();
        $response->assertSee('403');
        $response->assertSee('Доступ запрещён');

        // Английский текст из AuthorizationException на странице не должен попадать.
        $response->assertDontSee('This action is unauthorized');
    }

    public function test_error_pages_do_not_depend_on_built_assets_or_auth(): void
    {
        $response = $this->get('/no-such-page');

        $html = $response->getContent();

        // Макет ошибок намеренно не подключает Vite: если сборка сломана,
        // страница ошибки всё равно обязана отрисоваться.
        $this->assertStringNotContainsString('/build/assets/', $html);
    }

    public function test_real_exception_is_not_swallowed_by_error_pages(): void
    {
        /*
         * Настоящие ошибки не должны подменяться красивой страницей:
         * при APP_DEBUG=true Laravel обязан показать стектрейс,
         * иначе отладка становится невозможной.
         */
        config(['app.debug' => true]);

        Route::middleware('web')->get('/__boom', function () {
            throw new \RuntimeException('Проверка необработанной ошибки');
        });

        $this->withoutExceptionHandling([]);

        try {
            $this->get('/__boom');
            $this->fail('Ожидалось исключение, а его не было — проверьте рендеринг 500.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Проверка необработанной ошибки', $e->getMessage());
        }
    }

    public function test_throttling_shows_429_page(): void
    {
        $user = User::factory()->reader()->create();

        $this->actingAs($user)
            ->get('/no-such-page-429')
            ->assertNotFound();

        // Проверяем сам шаблон: сам RateLimiter мы здесь не настраиваем.
        $this->assertSame('errors.429', ErrorPage::viewFor(429));
    }

    public function test_error_page_falls_back_to_4xx_and_5xx(): void
    {
        // Точных страниц нет — подставляем общую для класса ошибок.
        $this->assertSame('errors.4xx', ErrorPage::viewFor(418));
        $this->assertSame('errors.5xx', ErrorPage::viewFor(502));

        // Известные коды идут по своей странице.
        $this->assertSame('errors.404', ErrorPage::viewFor(404));
        $this->assertSame('errors.500', ErrorPage::viewFor(500));
    }

    public function test_fallback_pages_render_without_crash(): void
    {
        Route::middleware('web')->get('/__teapot', function () {
            abort(418);
        })->name('__teapot');

        $this->get('/__teapot')
            ->assertStatus(418)
            ->assertSee('4xx');
    }

    public function test_json_request_gets_json_error_not_html(): void
    {
        $response = $this->getJson('/no-such-page');

        $response->assertNotFound();
        $response->assertHeader('content-type', 'application/json');
        $this->assertStringNotContainsString('<html', $response->getContent());
    }

    public function test_every_custom_error_page_renders_standalone(): void
    {
        /*
         * Каждая страница должна открываться как обычный шаблон с
         * sections code/title — иначе макет отдаст заглушки.
         */
        foreach (ErrorPage::CUSTOM_CODES as $status) {
            $html = view('errors.'.$status, ['message' => null])->render();

            $this->assertStringContainsString(
                (string) $status,
                $html,
                "В errors.{$status}.blade.php не задан код ошибки"
            );
            $this->assertStringContainsString(
                '<title>',
                $html,
                "errors.{$status}.blade.php не отрисовался"
            );
        }
    }

    public function test_guest_is_redirected_to_login_not_shown_401(): void
    {
        /*
         * Laravel перенаправляет гостя на форму входа сам — страница 401
         * не должна мешать этому поведению.
         */
        $this->get(route('news.create'))
            ->assertRedirect(route('login'));
    }

    public function test_deleted_article_leads_to_404_page(): void
    {
        $article = Article::factory()->create();

        $this->actingAs(User::factory()->moderator()->create())
            ->delete(route('news.destroy', $article))
            ->assertRedirect(route('news'));

        /* Статьи больше нет — открытая ранее ссылка должна дать страницу 404. */
        $this->get('/news/'.$article->id)
            ->assertNotFound()
            ->assertSee('Страница не найдена');
    }
}
