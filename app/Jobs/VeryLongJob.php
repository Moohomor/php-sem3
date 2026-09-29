<?php

namespace App\Jobs;

use App\Mail\NewArticleMail;
use App\Models\Article;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * ЛР10: «очень долгая» задача очереди (драйвер database).
 * Переносит из ArticleController::store отправку письма модераторам
 * о новой статье. Диспатч: VeryLongJob::dispatch($article->id).
 * Воркер: php artisan queue:work database --sleep=1.
 */
class VeryLongJob implements ShouldQueue
{
    use Dispatchable;
    public int $tries = 3;
    public int $timeout = 300;

    public int $articleId;

    public function __construct(int $articleId)
    {
        $this->articleId = $articleId;
    }

    public function handle(): void
    {
        $article = Article::find($this->articleId);
        if ($article === null) {
            return;
        }

        $moderatorRole = Role::where('slug', 'moderator')->first();
        $moderators = $moderatorRole ? $moderatorRole->users()->get() : collect();

        if ($moderators->isNotEmpty()) {
            Log::info('VeryLongJob: письмо о статье #' . $article->id . ' уходит модераторам', ['id' => $article->id]);
            Mail::to($moderators)->send(new NewArticleMail($article));
        } else {
            Log::warning('VeryLongJob: модераторы не найдены, письмо не отправлено', ['article_id' => $article->id]);
        }
    }
}
