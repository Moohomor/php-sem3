<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * ЛР13: кэширование списка новостей (включая пагинацию) и страницы статьи
 * с комментариями; сброс кэша при изменениях.
 */
class CachingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Cache::flush();
    }

    public function test_article_index_is_cached_per_pagination_page(): void
    {
        Article::factory(7)->create();

        $this->get(route('news', ['page' => 1]))->assertOk();
        $this->assertTrue(Cache::has('news.index.page.1'));

        $this->get(route('news', ['page' => 2]))->assertOk();
        $this->assertTrue(Cache::has('news.index.page.2'));
    }

    public function test_store_forgets_all_pages_of_article_index(): void
    {
        Article::factory(7)->create();

        $this->get(route('news', ['page' => 1]))->assertOk();
        $this->get(route('news', ['page' => 2]))->assertOk();

        $this->assertTrue(Cache::has('news.index.page.1'));
        $this->assertTrue(Cache::has('news.index.page.2'));

        $this->actingAs(User::factory()->moderator()->create())
            ->post(route('news.store'), [
                'title' => 'Новая статья для сброса кэша',
                'content' => 'Текст',
            ])
            ->assertRedirect();

        $this->assertFalse(Cache::has('news.index.page.1'));
        $this->assertFalse(Cache::has('news.index.page.2'));
    }

    public function test_article_show_is_cached_forever_with_comments(): void
    {
        $article = Article::factory()->create();
        Comment::factory()->moderated()->create([
            'article_id' => $article->id,
            'content' => 'Комментарий в кэше',
        ]);

        $this->get(route('news.show', $article))->assertOk()->assertSee('Комментарий в кэше');

        $this->assertTrue(Cache::has('news.show.'.$article->id));
    }

    public function test_new_comment_invalidates_article_show_cache(): void
    {
        $article = Article::factory()->create();
        $reader = User::factory()->reader()->create();

        $this->get(route('news.show', $article))->assertOk();
        $this->assertTrue(Cache::has('news.show.'.$article->id));

        $this->actingAs($reader)
            ->post(route('comments.store'), [
                'article_id' => $article->id,
                'content' => 'Новый комментарий',
            ])
            ->assertRedirect(route('news.show', $article->id));

        $this->assertFalse(Cache::has('news.show.'.$article->id));
    }

    public function test_database_cache_is_plain_arrays_and_survives_second_read(): void
    {
        /*
         * В Laravel 13 cache.serializable_classes=false: если в database-кэш
         * положить Eloquent-модели/Paginator, второе чтение упадёт с
         * __PHP_Incomplete_Class. Кэшируем только массивы.
         */
        config(['cache.default' => 'database']);
        Cache::flush();

        $article = Article::factory()->create(['title' => 'Статья из database-кэша']);

        $this->get(route('news'))
            ->assertOk()
            ->assertSee('Статья из database-кэша');

        $cached = Cache::get('news.index.page.1');
        $this->assertIsArray($cached);
        $this->assertIsArray($cached['items'][0]);
        array_walk_recursive($cached, fn ($value) => $this->assertFalse(is_object($value)));

        // Повторное чтение прогретого кэша не должно давать 500.
        $this->get(route('news'))
            ->assertOk()
            ->assertSee('Статья из database-кэша');

        $this->get(route('news.show', $article))->assertOk();
        $showCache = Cache::get('news.show.'.$article->id);
        $this->assertIsArray($showCache);
        $this->assertIsArray($showCache['article']);
        array_walk_recursive($showCache, fn ($value) => $this->assertFalse(is_object($value)));

        $this->get(route('news.show', $article))
            ->assertOk()
            ->assertSee('Статья из database-кэша');
    }

    public function test_update_and_destroy_flush_cache(): void
    {
        $article = Article::factory()->create();
        $moderator = User::factory()->moderator()->create();

        $this->get(route('news.show', $article))->assertOk();
        $this->assertTrue(Cache::has('news.show.'.$article->id));

        $this->actingAs($moderator)
            ->put(route('news.update', $article), [
                'title' => 'Изменённый заголовок',
                'content' => 'Изменённый текст',
            ])
            ->assertRedirect(route('news.show', $article));

        $this->assertFalse(Cache::has('news.show.'.$article->id));

        $this->get(route('news.show', $article))->assertOk();
        $this->assertTrue(Cache::has('news.show.'.$article->id));

        $this->actingAs($moderator)
            ->delete(route('news.destroy', $article))
            ->assertRedirect(route('news'));

        $this->assertFalse(Cache::has('news.show.'.$article->id));
    }
}
