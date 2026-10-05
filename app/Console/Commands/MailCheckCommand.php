<?php

namespace App\Console\Commands;

use App\Jobs\VeryLongJob;
use App\Mail\NewArticleMail;
use App\Models\Article;
use App\Models\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Диагностика ЛР8: показывает настройки SMTP и умеет отправлять
 * проверочное письмо, не создавая статью.
 */
class MailCheckCommand extends Command
{
    protected $signature = 'mail:check
                            {--to= : Отправить проверочное письмо на этот адрес}
                            {--article= : Вместо проверочного письма отправить уведомление об этой статье}';

    protected $description = 'Проверить настройки SMTP и (опционально) отправить тестовое письмо';

    public function handle(): int
    {
        $this->components->info('Текущая конфигурация почты:');

        foreach (VeryLongJob::smtpDiagnostics() as $key => $value) {
            $this->components->twoColumnDetail($key, (string) $value);
        }

        $this->components->twoColumnDetail('MAIL_FROM_ADDRESS', (string) config('mail.from.address'));
        $this->newLine();

        $to = $this->option('to');
        $articleId = $this->option('article');

        if ($to === null && $articleId === null) {
            $this->components->warn('Письмо не отправлялось. Используйте --to=адрес или --article=ID.');

            return self::SUCCESS;
        }

        $article = $articleId !== null
            ? Article::find((int) $articleId)
            : Article::first();

        if ($article === null) {
            $this->components->error('Статья не найдена. Создайте хотя бы одну: make seed');

            return self::FAILURE;
        }

        $recipients = $to !== null
            ? [(string) $to]
            : (Role::where('slug', 'moderator')->first()?->users->pluck('email')->all() ?? []);

        if ($recipients === []) {
            $this->components->error('Нет получателей: укажите --to=адрес.');

            return self::FAILURE;
        }

        $this->components->info('Отправляю письмо на: '.implode(', ', $recipients));

        try {
            Mail::to($recipients)->send(
                new NewArticleMail($article)
            );
        } catch (Throwable $e) {
            $this->components->error('Письмо не отправлено: '.$e->getMessage());
            $this->newLine();
            $this->components->warn('Частая причина: в MAIL_PASSWORD указан текст-заглушка, а не пароль приложения.');

            return self::FAILURE;
        }

        $this->components->info('Письмо отправлено успешно.');

        return self::SUCCESS;
    }
}
