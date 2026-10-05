<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Список пользователей с их ролями — для демонстрации ЛР7.
 */
class ListUsersCommand extends Command
{
    protected $signature = 'user:list {--role= : Отфильтровать по роли (moderator/reader)}';

    protected $description = 'Показать пользователей, их email и роли';

    public function handle(): int
    {
        $query = User::with('roles')->withCount('comments')->orderBy('id');

        $role = $this->option('role');

        if ($role !== null) {
            $query->whereHas('roles', fn ($q) => $q->where('slug', $role));
        }

        $users = $query->get();

        if ($users->isEmpty()) {
            $this->components->warn('Пользователей не найдено. Создайте: make moderator && make reader');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Имя', 'E-mail', 'Роли', 'Комментариев', 'Создан'],
            $users->map(fn (User $user) => [
                $user->id,
                $user->name,
                $user->email,
                $user->roles->pluck('slug')->join(', ') ?: '—',
                $user->comments_count,
                $user->created_at?->format('d.m.Y'),
            ])->all()
        );

        $this->newLine();
        $this->components->info('Всего: '.$users->count());

        return self::SUCCESS;
    }
}
