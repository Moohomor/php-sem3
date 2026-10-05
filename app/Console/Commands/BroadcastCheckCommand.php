<?php

namespace App\Console\Commands;

use App\Events\ArticleCreated;
use App\Models\Article;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Event;

/**
 * Диагностика ЛР11: показывает настройки вещания и позволяет отправить
 * событие о новой статье, не заходя в интерфейс.
 */
class BroadcastCheckCommand extends Command
{
    protected $signature = 'broadcast:check
                            {--dispatch= : Отправить событие ArticleCreated (id статьи)}
                            {--sync : Выполнить отправку немедленно, минуя очередь}';

    protected $description = 'Проверить настройки Pusher/Laravel Echo и (опционально) отправить событие';

    public function handle(): int
    {
        $driver = config('broadcasting.default');
        $key = config('broadcasting.connections.pusher.key');

        $this->components->info('Текущая конфигурация вещания:');
        $this->components->twoColumnDetail('BROADCAST_DRIVER', (string) $driver);
        $this->components->twoColumnDetail('PUSHER_APP_ID', (string) (config('broadcasting.connections.pusher.app_id') ?: 'пусто'));
        $this->components->twoColumnDetail('PUSHER_APP_KEY', $key ? 'задан' : 'пусто');
        $this->components->twoColumnDetail('PUSHER_APP_SECRET', config('broadcasting.connections.pusher.secret') ? 'задан' : 'пусто');
        $this->components->twoColumnDetail('PUSHER_APP_CLUSTER', (string) config('broadcasting.connections.pusher.cluster'));
        $this->newLine();

        if ($driver !== 'pusher') {
            $this->components->warn('Драйвер не pusher — события пишутся в лог, а не уходят в Pusher.');
            $this->components->warn('Включить: BROADCAST_DRIVER=pusher в .env, затем php artisan config:clear.');
        }

        if (! $key) {
            $this->components->error('PUSHER_APP_KEY не задан — отправка в Pusher невозможна.');
            $this->components->error('После правки .env выполните: make config-clear && make build');
        }

        $dispatchId = $this->option('dispatch');

        if ($dispatchId === null) {
            $this->newLine();
            $this->components->info('Событие не отправлялось. Используйте --dispatch=ID статьи.');

            return $key ? self::SUCCESS : self::FAILURE;
        }

        $article = Article::find((int) $dispatchId);

        if ($article === null) {
            $this->components->error('Статья с id='.$dispatchId.' не найдена.');

            return self::FAILURE;
        }

        $event = new ArticleCreated($article);

        if ($this->option('sync')) {
            /* Отправляем в обход очереди — удобно для проверки без воркера. */
            Event::dispatch($event);
            $this->components->info('Событие отправлено синхронно в канал "news".');
        } else {
            event($event);
            $this->components->info('Событие поставлено в очередь. Обработать: make queue-work');
        }

        return self::SUCCESS;
    }
}
