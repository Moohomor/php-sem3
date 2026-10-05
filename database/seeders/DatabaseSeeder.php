<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Comment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Порядок важен: сначала роли, потом пользователи (им уже нужны роли),
     * затем статьи и комментарии (им нужны пользователи).
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        /*
         * ЛР7: seeder сохраняет в таблицу пользователей модератора.
         * updateOrCreate вместо create — иначе повторный `make seed` падает
         * на уникальном индексе users.email.
         */
        $moderator = $this->ensureUser('moderator@example.com', 'Moderator', 'moderator');
        $reader = $this->ensureUser('test@example.com', 'Test User', 'reader');

        if (Article::count() > 0) {
            $this->command?->newLine();
            $this->command?->warn('Статьи уже есть: '.Article::count().' — пропускаю создание новых.');
            $this->command?->info('Полный сброс с данными: make migrate-fresh');

            return;
        }

        Article::factory(10)->create();

        /*
         * Комментарии привязываем к уже созданным статьям, иначе фабрика
         * CommentFactory создаст для каждого свою статью через Article::factory().
         */
        $articleIds = Article::pluck('id');

        /* ЛР9: часть комментариев модерирована, часть ждёт проверки. */
        Comment::factory(6)->moderated()->create([
            'article_id' => fn () => $articleIds->random(),
            'user_id' => $reader->id,
        ]);

        Comment::factory(2)->unmoderated()->create([
            'article_id' => fn () => $articleIds->random(),
            'user_id' => $reader->id,
        ]);

        Comment::factory(1)->moderated()->create([
            'article_id' => fn () => $articleIds->random(),
            'user_id' => $moderator->id,
        ]);

        $this->command?->newLine();
        $this->command?->info('Роли: '.Role::pluck('name', 'slug')->toJson());
        $this->command?->info('Модератор: moderator@example.com / password');
        $this->command?->info('Читатель:  test@example.com / password');
    }

    /**
     * Создаёт пользователя с ролью либо обновляет существующего.
     * Роль синхронизируется после сохранения: в role_user нужен id пользователя.
     */
    private function ensureUser(string $email, string $name, string $roleSlug): User
    {
        $user = User::where('email', $email)->first();

        if ($user === null) {
            $user = User::factory()->create([
                'name' => $name,
                'email' => $email,
            ]);
        }

        $user->roles()->sync([Role::where('slug', $roleSlug)->value('id')]);

        return $user;
    }
}
