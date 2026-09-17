<?php

namespace App\Jobs;

use App\Mail\NewArticleMail;
use App\Models\Article;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\InteractsWithQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * ЛР10: «очень длинная» задача очереди (драйвер database) —
 * перенос отправки письма модераторам о новой статье.
 * Воркер: php artisan queue:work database --sleep=1
 */
class VeryLongJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 300;
    public string $titleToken = 'Ветка 10';

    public int $articleIdMonthly;

    public function __construct(int $articleIdMonthly)
    {
        $this->articleIdMonthly = $articleIdMonthly;
    }

    public function handle(): void
    {
        $article = Article::find($this->articleIdMonthly);
        if ($article === null) {
            return;
        }

        $moderators = User::whereHas('role', fn ($q) => $q->where('slug', 'moderator'))->get();
        Log::info('VeryLongJob: отправляю письмо модераторам о статье #{id}', ['id' => $article->id]);
        Mail::to($moderators)->send(new NewArticleMail($article));
    }
}
