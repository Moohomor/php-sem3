<?php

use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Backend API (ЛР15)
|--------------------------------------------------------------------------
| REST-версия приложения. Все ответы — JSON.
|
| Аутентификация:
|   POST /api/signin              — регистрация читателя
|   POST /api/login               — вход, возвращает Bearer-токен Sanctum
|   POST /api/logout              — выход (нужен токен)
|
| Статьи:
|   GET    /api/news              — список статей с пагинацией
|   GET    /api/news/{article}    — статья с комментариями
|   GET    /api/news/create       — описание полей создания (модератор)
|   POST   /api/news              — создание (модератор)
|   GET    /api/news/{article}/edit — данные для редактирования (модератор)
|   PUT    /api/news/{article}    — изменение (модератор)
|   DELETE /api/news/{article}    — удаление (модератор)
*/

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name'),
        'version' => '1.0',
        'endpoints' => [
            'POST /api/signin',
            'POST /api/login',
            'POST /api/logout',
            'GET /api/news',
            'GET /api/news/{article}',
            'POST /api/news',
            'PUT /api/news/{article}',
            'DELETE /api/news/{article}',
        ],
    ]);
})->name('api.index');

Route::post('/signin', [AuthController::class, 'registration'])->name('api.signin.register');
Route::get('/signin', [AuthController::class, 'create'])->name('api.signin');
Route::post('/login', [AuthController::class, 'login'])->name('api.login.attempt');
Route::get('/login', [AuthController::class, 'showLogin'])->name('api.login');

/* Публичный просмотр статей. */
Route::get('/news', [ArticleController::class, 'index'])->name('api.news.index');

/* Служебные маршруты объявлены до /news/{article}, иначе плейсхолдер их перехватит. */
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
});

Route::middleware(['auth:sanctum', 'can:manage-articles'])->group(function () {
    Route::get('/news/create', [ArticleController::class, 'create'])->name('api.news.create');
    Route::post('/news', [ArticleController::class, 'store'])->name('api.news.store');
    Route::get('/news/{article}/edit', [ArticleController::class, 'edit'])->name('api.news.edit');
    Route::put('/news/{article}', [ArticleController::class, 'update'])->name('api.news.update');
    Route::delete('/news/{article}', [ArticleController::class, 'destroy'])->name('api.news.destroy');
});

Route::get('/news/{article}', [ArticleController::class, 'show'])->name('api.news.show');
