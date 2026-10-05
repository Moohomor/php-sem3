<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Состояние очередей: сколько заданий ждёт, сколько упало, что лежит в sessions.
 * Нужно, чтобы на демонстрации было видно, что воркер действительно разбирает jobs.
 */
class QueueStatusCommand extends Command
{
    protected $signature = 'queue:status {--failed : Показать список упавших заданий}';

    protected $description = 'Показать состояние очереди: ожидающие, упавшие и активные соединения';

    public function handle(): int
    {
        $connection = config('queue.default');

        $this->components->info('Драйвер очереди: '.$connection);

        if ($connection !== 'database') {
            $this->components->warn('Ожидание заданий можно посмотреть только для database-драйвера.');

            return self::SUCCESS;
        }

        try {
            $table = config('queue.connections.database.table', 'jobs');

            $waiting = DB::table($table)->count();

            /* У database-драйвера нет отдельной таблицы reservations:
               занятость задания хранится в колонке reserved_at. */
            $reserved = DB::table($table)->whereNotNull('reserved_at')->count();

            $failed = DB::table('failed_jobs')->count();
        } catch (Throwable $e) {
            $this->components->error('Нет доступа к таблице очереди: '.$e->getMessage());
            $this->components->warn('Выполните миграции: make migrate');

            return self::FAILURE;
        }

        $this->components->twoColumnDetail('Ожидают выполнения', (string) $waiting);
        $this->components->twoColumnDetail('В работе (reservations)', (string) $reserved);
        $this->components->twoColumnDetail('Упали', (string) $failed);
        $this->newLine();

        if ($this->option('failed') && $failed > 0) {
            $rows = DB::table('failed_jobs')
                ->orderByDesc('id')
                ->limit(10)
                ->get(['id', 'failed_at', 'exception']);

            foreach ($rows as $row) {
                $this->newLine();
                $this->components->twoColumnDetail('#'.$row->id, (string) $row->failed_at);
                $this->line(substr(str_replace("\n", ' ', (string) $row->exception), 0, 240));
            }

            return self::SUCCESS;
        }

        if ($waiting > 0) {
            $this->components->info('Есть задания в очереди. Обработать: make queue-work');
        }

        if ($failed > 0) {
            $this->components->warn('Есть упавшие задания. Подробности: make queue-status FAILED=1');
            $this->components->warn('Повторить: php artisan queue:retry all');
        }

        return self::SUCCESS;
    }
}
