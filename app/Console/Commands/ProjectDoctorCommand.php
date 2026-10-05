<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Comment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Общая проверка проекта перед демонстрацией: миграции, ключи, роли,
 * содержимое БД и настройки внешних сервисов (SMTP, Pusher).
 */
class ProjectDoctorCommand extends Command
{
    /**
     * Значения-заглушки из .env.example, которые нельзя оставлять в .env.
     *
     * @var array<int, string>
     */
    private const PLACEHOLDERS = [
        'your-',
        'вставьте',
        'создайте',
        'создать ',
        'changeme',
        'null',
        'example.com',
    ];

    protected $signature = 'doctor';

    protected $description = 'Диагностика проекта: БД, роли, почта, Pusher, очереди';

    public function handle(): int
    {
        $problems = 0;

        $this->components->info('== Миграции ==');
        $pending = $this->pendingMigrations();

        if ($pending === []) {
            $this->components->twoColumnDetail('Состояние', 'все применены');
        } else {
            $problems++;
            $this->components->twoColumnDetail('Не применены', implode(', ', $pending));
            $this->components->warn('  Исправить: make migrate');
        }

        $this->newLine();
        $this->components->info('== Данные ==');

        foreach ([
            'Роли' => Role::count(),
            'Пользователи' => User::count(),
            'Статьи' => Article::count(),
            'Комментарии' => Comment::count(),
            'Ожидают модерации' => Comment::unmoderated()->count(),
        ] as $label => $value) {
            $this->components->twoColumnDetail($label, (string) $value);
        }

        if (Role::count() === 0) {
            $problems++;
            $this->components->warn('  Ролей нет — права не работают. Исправить: make seed');
        }

        $withoutRole = User::doesntHave('roles')->count();

        if ($withoutRole > 0) {
            $problems++;
            $this->components->warn('  Пользователей без роли: '.$withoutRole.'. Исправить: make user MODEMAIL=... ROLE=moderator');
        }

        $this->newLine();
        $this->components->info('== Почта (ЛР8) ==');

        $password = (string) config('mail.mailers.smtp.password');

        $this->components->twoColumnDetail('MAIL_MAILER', (string) config('mail.default'));
        $this->components->twoColumnDetail('MAIL_HOST', (string) config('mail.mailers.smtp.host'));
        $this->components->twoColumnDetail('MAIL_PORT', (string) config('mail.mailers.smtp.port'));
        $this->components->twoColumnDetail('MAIL_SCHEME', config('mail.mailers.smtp.scheme') ?: 'не задан');
        $this->components->twoColumnDetail('MAIL_USERNAME', (string) config('mail.mailers.smtp.username'));

        if ($this->isPlaceholder($password)) {
            $problems++;
            $this->components->error('  MAIL_PASSWORD выглядит как заглушка — письма не уйдут (ошибка SMTP 535).');
            $this->components->warn('  Укажите пароль приложения mail.ru в .env, затем: make config-clear');
        } else {
            $this->components->twoColumnDetail('MAIL_PASSWORD', 'задан ('.strlen($password).' символов)');
        }

        $username = (string) config('mail.mailers.smtp.username');

        if ($this->isPlaceholder($username)) {
            $problems++;
            $this->components->error('  MAIL_USERNAME не задан или остался заглушкой.');
        }

        $this->newLine();
        $this->components->info('== Pusher (ЛР11) ==');

        $driver = config('broadcasting.default');
        $key = config('broadcasting.connections.pusher.key');

        $this->components->twoColumnDetail('BROADCAST_DRIVER', (string) $driver);

        if ($driver !== 'pusher') {
            $problems++;
            $this->components->warn('  Включите: BROADCAST_DRIVER=pusher в .env');
        }

        if ($this->isPlaceholder((string) $key)) {
            $problems++;
            $this->components->error('  PUSHER_APP_KEY не задан или остался заглушкой — вещание не работает.');
            $this->components->warn('  Впишите ключ из https://dashboard.pusher.com в .env');
            $this->components->warn('  Затем обязательно: make config-clear && make build');
        } else {
            $this->components->twoColumnDetail('PUSHER_APP_KEY', 'задан');
        }

        $secret = (string) config('broadcasting.connections.pusher.secret');

        if ($this->isPlaceholder($secret)) {
            $problems++;
            $this->components->error('  PUSHER_APP_SECRET не задан или остался заглушкой.');
        }

        $this->newLine();
        $this->components->info('== Прочее ==');
        $this->components->twoColumnDetail('APP_ENV', (string) config('app.env'));
        $this->components->twoColumnDetail('APP_DEBUG', config('app.debug') ? 'true' : 'false');
        $this->components->twoColumnDetail('DB_CONNECTION', (string) config('database.default'));

        if (Schema::hasTable('failed_jobs')) {
            $failed = DB::table('failed_jobs')->count();

            $this->components->twoColumnDetail('Упавшие задания', (string) $failed);

            if ($failed > 0) {
                $this->components->warn('  Посмотреть: make queue-status-failed');
            }
        }

        $this->newLine();

        if ($problems === 0) {
            $this->components->info('Проблем не найдено.');

            return self::SUCCESS;
        }

        $this->components->warn('Найдено проблем: '.$problems);

        return self::SUCCESS;
    }

    /**
     * Пустое значение или одна из типовых заглушек из .env.example.
     */
    private function isPlaceholder(string $value): bool
    {
        $normalized = mb_strtolower(trim($value));

        if ($normalized === '') {
            return true;
        }

        foreach (self::PLACEHOLDERS as $marker) {
            if (str_contains($normalized, $marker)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function pendingMigrations(): array
    {
        $migrations = glob(database_path('migrations/*.php')) ?: [];

        $ran = DB::table('migrations')->pluck('migration')->all();

        $pending = [];

        foreach ($migrations as $file) {
            $name = basename($file, '.php');

            if (! in_array($name, $ran, true)) {
                $pending[] = $name;
            }
        }

        return $pending;
    }
}
