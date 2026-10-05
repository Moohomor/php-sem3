<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Comment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Демонстрационные данные для всех лабораторных: роли, пользователи,
 * статьи и комментарии в разных состояниях модерации.
 */
class DemoDataCommand extends Command
{
    protected $signature = 'demo:data
                            {--articles=12 : Сколько статей создать}
                            {--moderated=5 : Сколько модерированных комментариев}
                            {--pending=3 : Сколько комментариев в ожидании}';

    protected $description = 'Заполнить БД демонстрационными данными (роли, пользователи, статьи, комментарии)';

    public function handle(): int
    {
        if (Role::count() === 0) {
            $this->components->warn('Таблица ролей пуста — выполняю RoleSeeder.');
            $this->call('db:seed', ['--class' => 'RoleSeeder']);
        }

        $moderator = $this->ensureUser(
            'moderator@example.com',
            'Модератор (демо)',
            'moderator'
        );

        $reader = $this->ensureUser(
            'test@example.com',
            'Читатель (демо)',
            'reader'
        );

        $articleCount = Article::count();

        if ($articleCount === 0) {
            Article::factory((int) $this->option('articles'))->create();
            $this->components->info('Создано статей: '.$this->option('articles'));
        } else {
            $this->components->info('Статьи уже есть: '.$articleCount.' — пропускаю.');
        }

        $this->createComments((int) $this->option('moderated'), true, $reader, $moderator);
        $this->createComments((int) $this->option('pending'), false, $reader, $moderator);

        $this->newLine();
        $this->components->twoColumnDetail('Модератор', 'moderator@example.com / password');
        $this->components->twoColumnDetail('Читатель', 'test@example.com / password');
        $this->newLine();
        $this->components->info('Далее: make serve, затем make queue-work и make mail-check.');

        return self::SUCCESS;
    }

    /**
     * Создаёт комментарии, равномерно распределяя их по статьям и пользователям.
     * Имя автора берём у модели пользователя, а не у фабрики — иначе в базе
     * расходятся Comment.author и Comment.user->name.
     */
    private function createComments(int $count, bool $moderated, User $reader, User $moderator): void
    {
        if ($count < 1) {
            return;
        }

        $articleIds = Article::pluck('id');

        if ($articleIds->isEmpty()) {
            $this->components->warn('Нет статей — комментарии не созданы.');

            return;
        }

        $authors = [$reader, $reader, $moderator];

        Comment::factory($count)
            ->{$this->stateName($moderated)}()
            ->create()
            ->each(function (Comment $comment, int $index) use ($articleIds, $authors) {
                $author = $authors[$index % count($authors)];

                $comment->update([
                    'article_id' => $articleIds->random(),
                    'user_id' => $author->id,
                    'author' => $author->name,
                ]);
            });

        $this->components->info(sprintf(
            'Создано комментариев (%s): %d',
            $moderated ? 'модерировано' : 'ожидают модерации',
            $count
        ));
    }

    private function stateName(bool $moderated): string
    {
        return $moderated ? 'moderated' : 'unmoderated';
    }

    private function ensureUser(string $email, string $name, string $roleSlug): User
    {
        $user = User::where('email', $email)->first();

        if ($user === null) {
            $user = User::factory()->create([
                'name' => $name,
                'email' => $email,
            ]);
        }

        $user->save();

        /* Роль синхронизируем после сохранения: в role_user нужен id пользователя. */
        $user->roles()->sync([Role::where('slug', $roleSlug)->value('id')]);

        return $user;
    }
}
