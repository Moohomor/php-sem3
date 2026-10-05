<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Sanctum-токены (ЛР6): что выдано, кому и когда.
 */
class ListTokensCommand extends Command
{
    protected $signature = 'tokens:list {--revoke= : Отозвать токен по его id}';

    protected $description = 'Показать выданные Sanctum-токены или отозвать один из них';

    public function handle(): int
    {
        if (! DB::getSchemaBuilder()->hasTable('personal_access_tokens')) {
            $this->components->warn('Таблица токенов отсутствует. Выполните: make migrate');

            return self::FAILURE;
        }

        $revoke = $this->option('revoke');

        if ($revoke !== null) {
            $deleted = DB::table('personal_access_tokens')->where('id', $revoke)->delete();

            $deleted
                ? $this->components->info('Токен #'.$revoke.' отозван.')
                : $this->components->error('Токен #'.$revoke.' не найден.');

            return $deleted ? self::SUCCESS : self::FAILURE;
        }

        $tokens = DB::table('personal_access_tokens')
            ->where('tokenable_type', 'App\Models\User')
            ->orderByDesc('id')
            ->get(['id', 'tokenable_id', 'name', 'abilities', 'last_used_at', 'created_at']);

        if ($tokens->isEmpty()) {
            $this->components->warn('Токенов нет. Войдите на сайте: /login');

            return self::SUCCESS;
        }

        $emails = DB::table('users')->pluck('email', 'id');

        $this->table(
            ['ID', 'Пользователь', 'Имя', 'Права', 'Последнее использование', 'Создан'],
            $tokens->map(fn ($token) => [
                $token->id,
                $emails[$token->tokenable_id] ?? ('user#'.$token->tokenable_id),
                $token->name,
                $token->abilities,
                $token->last_used_at ? date('d.m.Y H:i', strtotime((string) $token->last_used_at)) : '—',
                date('d.m.Y H:i', strtotime((string) $token->created_at)),
            ])->all()
        );

        $this->newLine();
        $this->components->warn('Значения токенов скрыты — в таблице хранится только их хеш.');

        return self::SUCCESS;
    }
}
