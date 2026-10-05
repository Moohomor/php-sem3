<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Сброс пароля пользователя (для демонстрации ЛР6 — аутентификация).
 */
class SetPasswordCommand extends Command
{
    protected $signature = 'user:password
                            {email : E-mail пользователя}
                            {--password= : Новый пароль (по умолчанию — password)}';

    protected $description = 'Сбросить пароль пользователя';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $password = (string) ($this->option('password') ?: 'password');

        $user = User::where('email', $email)->first();

        if ($user === null) {
            $this->components->error('Пользователь '.$email.' не найден.');

            return self::FAILURE;
        }

        $user->update(['password' => $password]);

        $this->components->info('Пароль пользователя '.$email.' обновлён: '.$password);

        return self::SUCCESS;
    }
}
