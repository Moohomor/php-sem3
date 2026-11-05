<?php

namespace App\Console\Commands;

use App\Mail\UsageReportMail;
use App\Models\ArticleView;
use App\Models\Comment;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * ЛР14: ежедневная статистика использования сайта для модераторов.
 *
 * Команда запускается планировщиком каждую минуту (для демонстрации) и
 * отправляет письмо с количеством просмотров статей и новых комментариев.
 */
class SendUsageReport extends Command
{
    protected $signature = 'report:usage {--date= : Дата в формате Y-m-d (по умолчанию сегодня)}';

    protected $description = 'Отправить модераторам статистику просмотров статей и новых комментариев';

    public function handle(): int
    {
        $date = $this->resolveDate();

        if ($date === null) {
            $this->error('Неверный формат даты. Используйте Y-m-d.');

            return self::FAILURE;
        }

        $views = ArticleView::whereDate('created_at', $date->toDateString())->count();
        $comments = Comment::whereDate('created_at', $date->toDateString())->count();

        $moderators = Role::where('slug', 'moderator')->first()?->users ?? collect();

        if ($moderators->isEmpty()) {
            $this->warn('Модераторы не найдены: письмо со статистикой не отправлено.');
            Log::warning('report:usage: модераторы не найдены', [
                'date' => $date->toDateString(),
                'views' => $views,
                'comments' => $comments,
            ]);

            return self::SUCCESS;
        }

        $recipients = $this->deliverableRecipients($moderators);

        if ($recipients->isEmpty()) {
            $this->warn('Нет доставляемых адресов модераторов: письмо не отправлено.');
            Log::warning('report:usage: нет доставляемых адресов', [
                'date' => $date->toDateString(),
                'moderators' => $moderators->pluck('email')->all(),
            ]);

            return self::SUCCESS;
        }

        $mail = new UsageReportMail(
            $date->format('d.m.Y'),
            $views,
            $comments,
        );

        $sent = [];
        $failed = [];

        foreach ($recipients as $email) {
            try {
                Mail::to($email)->send($mail);
                $sent[] = $email;
            } catch (Throwable $e) {
                $failed[$email] = $e->getMessage();
            }
        }

        $this->info("Статистика за {$date->format('d.m.Y')}: просмотров — {$views}, новых комментариев — {$comments}.");
        $this->info('Отправлено писем: '.count($sent).'.');

        if ($failed !== []) {
            $this->warn('Не удалось отправить писем: '.count($failed).'.');
            Log::error('report:usage: часть писем не отправлена', [
                'date' => $date->toDateString(),
                'failed' => $failed,
            ]);
        }

        return self::SUCCESS;
    }

    private function resolveDate(): ?CarbonInterface
    {
        $option = $this->option('date');

        if ($option === null || $option === '') {
            return today();
        }

        try {
            return Carbon::createFromFormat('Y-m-d', (string) $option)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * В демонстрационной БД есть адрес moderator@example.com — у example.com
     * нет почтового сервера, и SMTP отклоняет такое письмо. При реальной
     * отправке отбрасываем заведомо недоставляемые адреса, а для array/log
     * (тесты, локальная разработка) оставляем всех получателей.
     *
     * @param  Collection<int, User>  $moderators
     * @return Collection<int, string>
     */
    private function deliverableRecipients(Collection $moderators): Collection
    {
        $emails = $moderators->pluck('email')->filter()->unique()->values();

        if (config('mail.default') !== 'smtp') {
            return $emails;
        }

        $reserved = ['example.com', 'example.net', 'example.org', 'example', 'localhost', 'test', 'invalid', 'local'];

        return $emails->reject(function (string $email) use ($reserved) {
            $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));

            foreach ($reserved as $name) {
                if ($domain === $name || str_ends_with($domain, '.'.$name)) {
                    return true;
                }
            }

            return false;
        })->values();
    }
}
