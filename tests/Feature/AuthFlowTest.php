<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ЛР3: страница signin, CSRF, валидация и json-ответ при регистрации.
 * ЛР6: авторизация, токен Sanctum, выход с аннулированием сессии.
 */
class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_signin_page_is_available(): void
    {
        $this->get(route('signin'))
            ->assertOk()
            ->assertSee('Регистрация', false);
    }

    public function test_registration_validates_input(): void
    {
        $this->post(route('signin.register'), [])
            ->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_registration_rejects_weak_password_and_bad_email(): void
    {
        $this->post(route('signin.register'), [
            'name' => 'Тест',
            'email' => 'не-email',
            'password' => '123',
        ])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_registration_stores_user_and_returns_json(): void
    {
        $response = $this->postJson(route('signin.register'), [
            'name' => 'Иван Иванов',
            'email' => 'ivan@example.com',
            'password' => 'secret123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'ivan@example.com')
            ->assertJsonPath('user.roles.0', 'reader');

        $this->assertDatabaseHas('users', ['email' => 'ivan@example.com']);

        $user = User::where('email', 'ivan@example.com')->firstOrFail();
        $this->assertTrue($user->isReader());
        $this->assertFalse($user->isModerator());

        // Пароль должен храниться в виде хеша, а не открытым текстом.
        $this->assertNotSame('secret123', $user->password);
    }

    public function test_registration_redirects_for_plain_html_request(): void
    {
        $this->post(route('signin.register'), [
            'name' => 'Пётр',
            'email' => 'petr@example.com',
            'password' => 'secret123',
        ])->assertRedirect(route('login'));
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post(route('signin.register'), [
            'name' => 'Дубль',
            'email' => 'taken@example.com',
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_creates_sanctum_token_and_redirects_home(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'secret123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_returns_token_in_json_mode(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $response = $this->postJson(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_removes_only_current_session_token(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        // Токен из другого устройства — его logout не должен трогать.
        $otherToken = $user->createToken('other-device')->accessToken;

        $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $otherToken->id]);
    }

    public function test_protected_news_routes_require_authentication(): void
    {
        $this->get(route('news.create'))->assertRedirect(route('login'));
        $this->get(route('comments.index'))->assertRedirect(route('login'));
    }

    public function test_guest_cannot_delete_article(): void
    {
        $article = Article::factory()->create();

        $this->delete(route('news.destroy', $article))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('articles', ['id' => $article->id]);
    }

    public function test_reader_cannot_create_article(): void
    {
        $reader = User::factory()->reader()->create();

        $this->actingAs($reader)
            ->post(route('news.store'), [
                'title' => 'Попытка',
                'content' => 'Текст',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('articles', ['title' => 'Попытка']);
    }

    public function test_moderator_can_create_article(): void
    {
        $moderator = User::factory()->moderator()->create();

        $this->actingAs($moderator)
            ->post(route('news.store'), [
                'title' => 'Новость модератора',
                'content' => 'Текст новости',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('articles', ['title' => 'Новость модератора']);
    }

    public function test_role_slug_is_not_hardcoded_in_database(): void
    {
        $this->assertSame(
            ['moderator', 'reader'],
            Role::orderBy('id')->pluck('slug')->all()
        );
    }
}
