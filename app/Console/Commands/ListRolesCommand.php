<?php

namespace App\Console\Commands;

use App\Models\Role;
use Illuminate\Console\Command;

/**
 * Роли и количество пользователей в каждой — демонстрация ЛР7.
 */
class ListRolesCommand extends Command
{
    protected $signature = 'roles:list';

    protected $description = 'Показать роли и число пользователей в каждой';

    public function handle(): int
    {
        $roles = Role::withCount('users')->orderBy('id')->get();

        if ($roles->isEmpty()) {
            $this->components->warn('Ролей нет. Выполните: make seed');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Slug', 'Название', 'Пользователей'],
            $roles->map(fn (Role $role) => [
                $role->id,
                $role->slug,
                $role->name,
                $role->users_count,
            ])->all()
        );

        return self::SUCCESS;
    }
}
