<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Создание/обновление пользователя с ролью — для демонстрации ЛР7 (роли и шлюзы).
 *
 *   php artisan user:make moderator@example.com --role=moderator
 *   php artisan user:make reader@example.com   --role=reader
 *   php artisan user:make demo@example.com     --name="Демо" --password=secret
 */
class MakeUserCommand extends Command
{
    protected $signature = 'user:make
                            {email : E-mail пользователя}
                            {--role=reader : Роль: moderator или reader}
                            {--name= : Имя (по умолчанию — из роли)}
                            {--password= : Пароль (по умолчанию — password)}
                            {--show-token : Показать выданный Sanctum-токен}';

    protected $description = 'Создать или обновить пользователя с указанной ролью (moderator/reader)';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error('Некорректный e-mail: '.$email);

            return self::FAILURE;
        }

        $slug = Str::lower((string) $this->option('role'));

        if (! in_array($slug, ['moderator', 'reader'], true)) {
            $this->components->error('Неизвестная роль: '.$slug.'. Допустимо: moderator, reader.');

            return self::FAILURE;
        }

        $role = Role::where('slug', $slug)->first();

        if ($role === null) {
            $this->components->error('Роль «'.$slug.'» отсутствует. Выполните: php artisan db:seed');

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: 'password');
        $name = (string) ($this->option('name') ?: match ($slug) {
            'moderator' => 'Модератор',
            default => 'Читатель',
        });

        $user = User::where('email', $email)->first();

        if ($user === null) {
            $user = new User(['email' => $email]);
            $this->components->info('Создан новый пользователь '.$email);
        } else {
            $this->components->info('Обновлён существующий пользователь '.$email);
        }

        $user->fill([
            'name' => $name,
            'password' => $password,
        ]);
        $user->save();

        /* Синхронизируем роль уже после сохранения: в role_user нужен id пользователя. */
        $user->roles()->sync([$role->id]);

        $this->components->twoColumnDetail('Имя', $user->name);
        $this->components->twoColumnDetail('E-mail', $user->email);
        $this->components->twoColumnDetail('Пароль', $password);
        $this->components->twoColumnDetail('Роль', $role->name.' ('.$role->slug.')');

        if ($this->option('show-token')) {
            $token = $user->createToken('cli-token')->plainTextToken;
            $this->newLine();
            $this->components->twoColumnDetail('Sanctum-токен', $token);
        }

        return self::SUCCESS;
    }
}
