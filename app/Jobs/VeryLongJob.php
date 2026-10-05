<?php

namespace App\Jobs;

use App\Mail\NewArticleMail;
use App\Models\Article;
use App\Models\Role;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * ЛР10: «очень долгая» задача очереди (драйвер database).
 * Переносит из ArticleController::store отправку письма модераторам
 * о новой статье. Диспатч: VeryLongJob::dispatch($article->id).
 * Воркер: php artisan queue:work database --sleep=1
 *         или make queue-work
 */
class VeryLongJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    /**
     * Число попыток выполнения задания.
     */
    public int $tries = 3;

    /**
     * Сколько секунд воркер будет ждать завершения задания, прежде чем
     * считать его упавшим. Должно быть ЗНАЧИТЕЛЬНО меньше DB_QUEUE_RETRY_AFTER
     * (config/queue.php, по умолчанию 90), иначе задание перезаберут.
     */
    public int $timeout = 60;

    public function __construct(public int $articleId) {}

    public function handle(): void
    {
        $article = Article::find($this->articleId);

        if ($article === null) {
            Log::warning('VeryLongJob: статья не найдена, письмо не отправлено', [
                'article_id' => $this->articleId,
            ]);

            return;
        }

        $moderators = Role::where('slug', 'moderator')->first()?->users ?? collect();

        if ($moderators->isEmpty()) {
            Log::warning('VeryLongJob: модераторы не найдены, письмо не отправлено', [
                'article_id' => $article->id,
            ]);

            return;
        }

        $emails = $moderators->pluck('email')->unique()->values();
        $skipped = $this->undeliverable($emails);
        $recipients = $emails->reject(fn (string $email) => in_array($email, $skipped, true))->values();

        if ($skipped !== []) {
            /*
             * Демонстрационные адреса вида moderator@example.com оставлены
             * сидером. Почтовый сервер отвечает на них 550 «non-local recipient
             * verification failed» и отклоняет письмо целиком, поэтому такие
             * адреса отсекаем заранее.
             */
            Log::warning('VeryLongJob: пропущены недоставляемые адреса', [
                'article_id' => $article->id,
                'skipped' => $skipped,
            ]);
        }

        if ($recipients->isEmpty()) {
            Log::warning('VeryLongJob: нет доставляемых получателей, письмо не отправлено', [
                'article_id' => $article->id,
            ]);

            return;
        }

        /*
         * ЛР8: рассылка модераторам при добавлении новой статьи.
         *
         * Письма отправляем ПО ОДНОМУ, а не одним письмом на всех: SMTP
         * отклоняет письмо целиком, если хотя бы один получатель недоступен
         * (550), и тогда письмо не доходит даже до тех, кому надо. Отдельная
         * отправка даёт каждому модератору независимый шанс получить письмо.
         */
        $sent = [];
        $failed = [];

        foreach ($recipients as $email) {
            try {
                Mail::to($email)->send(new NewArticleMail($article));
                $sent[] = $email;
            } catch (Throwable $e) {
                $failed[$email] = $e->getMessage();
            }
        }

        if ($sent !== []) {
            Log::info('VeryLongJob: письмо о статье отправлено модераторам', [
                'article_id' => $article->id,
                'recipients' => $sent,
            ]);
        }

        if ($failed !== []) {
            /* Не повод ронять задание: получатели без письма переживут. */
            Log::error('VeryLongJob: письмо не отправлено части получателей', [
                'article_id' => $article->id,
                'mailer' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'failed' => $failed,
            ]);
        }
    }

    /**
     * Адреса, заведомо не доставляемые: example.com, .test, .invalid и т.п.
     * Зарезервированы RFC 2606/6761 и не имеют почтовых серверов.
     *
     * @param  Collection<int, string>  $emails
     * @return array<int, string>
     */
    private function undeliverable($emails): array
    {
        $reserved = [
            'example.com', 'example.net', 'example.org', 'example',
            'localhost', 'test', 'invalid', 'local',
        ];

        return $emails
            ->filter(function (string $email) use ($reserved) {
                $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));

                if ($domain === '') {
                    return true;
                }

                foreach ($reserved as $name) {
                    if ($domain === $name || str_ends_with($domain, '.'.$name)) {
                        return true;
                    }
                }

                return false;
            })
            ->values()
            ->all();
    }

    /**
     * Список причин, по которым SMTP может не принять письмо.
     * Используется командой make mail-check.
     */
    public static function smtpDiagnostics(): array
    {
        $password = (string) config('mail.mailers.smtp.password');

        return [
            'MAIL_PASSWORD' => $password === '' ? 'пусто' : 'задан ('.strlen($password).' символов)',
            'MAIL_USERNAME' => config('mail.mailers.smtp.username') ?: 'пусто',
            'MAIL_SCHEME' => config('mail.mailers.smtp.scheme') ?: 'не задан (TLS выключен)',
            'MAIL_HOST' => config('mail.mailers.smtp.host'),
            'MAIL_PORT' => config('mail.mailers.smtp.port'),
        ];
    }
}
