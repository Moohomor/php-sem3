<?php

namespace App\Http\Middleware;

use App\Models\Article;
use App\Models\ArticleView;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ЛР14: сохраняет в БД каждый запрос на просмотр статьи.
 *
 * Посредник подключается к маршруту news.show. Пишем только успешно
 * обработанные GET-запросы — 404 по несуществующей статье в статистику
 * просмотров попадать не должен.
 */
class TrackArticleView
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || $response->getStatusCode() >= 400) {
            return $response;
        }

        $article = $request->route('article');
        $articleId = $article instanceof Article ? $article->id : null;

        try {
            ArticleView::create([
                'article_id' => $articleId,
                'user_id' => $request->user()?->id,
                'method' => $request->method(),
                'path' => $request->path(),
                'url' => $request->fullUrl(),
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 2000),
            ]);
        } catch (\Throwable $e) {
            /*
             * Статистика не должна ломать просмотр статьи: если таблицы ещё
             * нет или БД недоступна, просто пишем предупреждение в лог.
             */
            report($e);
        }

        return $response;
    }
}
