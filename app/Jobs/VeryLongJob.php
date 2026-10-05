<?php

namespace App\Jobs;

use App\Mail\NewArticleMail;
use App\Models\Article;
use App\Models\Role;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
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

        try {
            /* ЛР8: рассылка модераторам при добавлении новой статьи. */
            Mail::to($moderators->pluck('email'))->send(new NewArticleMail($article));

            Log::info('VeryLongJob: письмо о статье отправлено модераторам', [
                'article_id' => $article->id,
                'recipients' => $moderators->pluck('email')->all(),
            ]);
        } catch (Throwable $e) {
            /*
             * Письмо не ушло — это не повод ронять всё демо. Пишем понятное
             * сообщение в лог (чаще всего виноват MAIL_PASSWORD в .env) и
             * отпускаем задание, иначе оно будет падать три раза подряд.
             */
            Log::error('VeryLongJob: не удалось отправить письмо — '.$e->getMessage(), [
                'article_id' => $article->id,
                'mailer' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
            ]);
        }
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
