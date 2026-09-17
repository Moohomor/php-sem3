<?php

namespace App\Jobs;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Queueable;
use Illuminate\Queue\SerializesModels;

/**
 * Ветка 11 — «долгая» задача в очереди database (ЛР10).
 * Docker-окружение без Horizon/RRD: для приёма запускаете
 *   docker compose exec app php artisan queue:work database --sleep=1
 */
class VeryLongJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public int $timeout = 300;

    /** id статьи, к которой привяжем долгий комментарий */
    public int $articleId1;

    public function __construct(int $articleId1)
    {
        $this->articleId1 = $articleId1;
    }

    /** Тяжёлая работа: пишет фоновый комментарий с случайной задержкой. */
    public function handle(): void
    {
        usleep(random_int(1, 3) * 100000);

        Comment::create([
            'article_id' => $this->articleId1,
            'author' => 'Очередь (ЛР10)',
            'content' => 'Долгая обработка через очередь database.',
        ]);
    }
}
