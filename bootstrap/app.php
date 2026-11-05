<?php

use App\Http\Middleware\TrackArticleView;
use App\Support\ErrorPage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /* ЛР14: посредник учёта просмотров статьи. */
        $middleware->alias([
            'track.article' => TrackArticleView::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        /*
         * ЛР14: по заданию команда статистики запускается каждую минуту.
         * withoutOverlapping не даёт двум копиям отчёта работать одновременно.
         */
        $schedule->command('report:usage')->everyMinute()->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * Собственные страницы ошибок.
         *
         * Laravel и без этого находит views/errors/{code}.blade.php, но тексты
         * там англоязычные и без навигации. Этот обработчик подставляет
         * русские страницы из resources/views/errors/ и кладёт в них текст
         * исключения (для 403 это «Это действие запрещено» от шлюзов).
         *
         * Намеренно НЕ перехватываем обычные Throwable: при APP_DEBUG=true
         * Laravel обязан показать страницу отладки со стектрейсом. Настоящая
         * ошибка 500 приходит сюда как HttpException только после обёртки
         * в prepareResponse(), но наш renderable-колбэк вызывается раньше —
         * до неё, поэтому реальные 500 в debug-режиме не пострадают.
         */
        $exceptions->renderable(function (HttpException $e, Request $request) {
            if ($request->expectsJson()) {
                /* JSON-клиентам отдаём сообщение, а не HTML-страницу. */
                return null;
            }

            $status = $e->getStatusCode();

            /*
             * Шлюзы (Gate/Policy) бросают AuthorizationException с английским
             * текстом по умолчанию — показываем на странице свой.
             */
            $message = $e->getMessage();

            if ($message === 'This action is unauthorized.' || $message === 'Forbidden') {
                $message = null;
            }

            return response()->view(
                ErrorPage::viewFor($status),
                ['message' => $message ?: null],
                $status,
                $e->getHeaders(),
            );
        });
    })->create();
