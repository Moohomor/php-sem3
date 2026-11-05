<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ЛР15: REST API — регистрация, вход по токену, CRUD статей.
 */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_api_index_is_available(): void
    {
        $this->getJson('/api')
            ->assertOk()
            ->assertJsonPath('name', config('app.name'))
            ->assertJsonStructure(['endpoints']);
    }

    public function test_registration_returns_json_and_reader_role(): void
    {
        $this->postJson('/api/signin', [
            'name' => 'API Reader',
            'email' => 'api-reader@example.com',
            'password' => 'secret123',
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'api-reader@example.com')
            ->assertJsonPath('user.roles.0', 'reader');

        $this->assertTrue(User::where('email', 'api-reader@example.com')->firstOrFail()->isReader());
    }

    public function test_login_returns_sanctum_token(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_rejects_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_public_article_endpoints_return_json(): void
    {
        $article = Article::factory()->create(['title' => 'API-статья']);

        $this->getJson('/api/news')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'API-статья');

        $this->getJson('/api/news/'.$article->id)
            ->assertOk()
            ->assertJsonPath('article.title', 'API-статья')
            ->assertJsonStructure(['article', 'comments']);
    }

    public function test_protected_endpoint_requires_token(): void
    {
        $this->postJson('/api/news', [
            'title' => 'Без токена',
            'content' => 'Текст',
        ])->assertUnauthorized();
    }

    public function test_moderator_can_crud_articles_through_api(): void
    {
        $moderator = User::factory()->moderator()->create();
        $token = $moderator->createToken('api-test')->plainTextToken;

        $headers = ['Authorization' => 'Bearer '.$token];

        $created = $this->withHeaders($headers)->postJson('/api/news', [
            'title' => 'Статья через API',
            'content' => 'Содержимое',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('article.title', 'Статья через API');

        $articleId = $created->json('article.id');

        $this->withHeaders($headers)
            ->getJson('/api/news/'.$articleId.'/edit')
            ->assertOk()
            ->assertJsonPath('article.title', 'Статья через API');

        $this->withHeaders($headers)
            ->putJson('/api/news/'.$articleId, [
                'title' => 'Обновлено через API',
                'content' => 'Новое содержимое',
            ])
            ->assertOk()
            ->assertJsonPath('article.title', 'Обновлено через API');

        $this->withHeaders($headers)
            ->deleteJson('/api/news/'.$articleId)
            ->assertOk()
            ->assertJsonPath('message', 'Новость удалена.');

        $this->assertDatabaseMissing('articles', ['id' => $articleId]);
    }

    public function test_reader_cannot_create_article_through_api(): void
    {
        $reader = User::factory()->reader()->create();
        $token = $reader->createToken('api-test')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/news', [
                'title' => 'Нельзя',
                'content' => 'Текст',
            ])
            ->assertForbidden();
    }

    public function test_logout_deletes_current_token(): void
    {
        $user = User::factory()->reader()->create();
        $token = $user->createToken('api-test')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer '.$token])
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
