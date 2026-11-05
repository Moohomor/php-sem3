<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\MainController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
| ЛР5: новости (CRUD) — просмотр публичный, изменения под auth (ЛР6).
| ЛР7/ДЗ4: роли (модератор/читатель), шлюзы: комментарии создаёт
|         авторизованный пользователь, редактирует/удаляет автор
|         комментария, интерфейс — только для автора и модератора.
*/

Route::get('/', [MainController::class, 'index'])->name('home');

Route::get('/about', function () {
    return view('about');
})->name('about');

Route::get('/contacts', function () {
    /* ЛР1: данные страницы передаются в шаблон методом view. */
    $contacts = [
        'Email' => 'info@example.com',
        'Телефон' => '+7 (999) 123-45-67',
        'Адрес' => 'г. Москва, ул. Примерная, д. 1',
        'Группа' => '251-321',
        'ФИО' => 'Каргин Марк Александрович',
    ];

    return view('contacts', compact('contacts'));
})->name('contacts');

/* ЛР2: галерея — список и полная картинка отдельной записи */
Route::get('/gallery', [MainController::class, 'galleries'])->name('gallery.index');
Route::get('/gallery/{id}', [MainController::class, 'gallery'])->name('gallery');

/* ---------- Аутентификация (ЛР6) ---------- */
Route::get('/signin', [AuthController::class, 'create'])->name('signin');
Route::post('/signin', [AuthController::class, 'registration'])->name('signin.register');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/* ---------- Новости (ЛР5): просмотр публичный ---------- */
Route::get('/news', [ArticleController::class, 'index'])->name('news');

/* ---------- Изменение новостей — только модератор (ЛР7) ---------- */
Route::middleware(['auth:sanctum', 'can:manage-articles'])->prefix('news')->group(function () {
    Route::get('/create', [ArticleController::class, 'create'])->name('news.create');
    Route::post('/', [ArticleController::class, 'store'])->name('news.store');
    Route::get('/{article}/edit', [ArticleController::class, 'edit'])->name('news.edit');
    Route::put('/{article}', [ArticleController::class, 'update'])->name('news.update');
    Route::delete('/{article}', [ArticleController::class, 'destroy'])->name('news.destroy');
});

/* Публичный просмотр отдельной статьи — объявлен ПОСЛЕ группы с /news/create,
   чтобы маршрут /news/{article} не перехватывал /news/create (был баг 404). */
Route::get('/news/{article}', [ArticleController::class, 'show'])
    ->middleware('track.article')
    ->name('news.show');

/* ---------- Комментарии (ДЗ3/ДЗ4): создаёт авторизованный, правят автор/модератор ---------- */
Route::middleware('auth:sanctum')->group(function () {
    /* ЛР12: переход по уведомлению отмечает его прочитанным и открывает статью. */
    Route::get('/notifications/{notification}/read', [NotificationController::class, 'read'])
        ->name('notifications.read');

    Route::get('/comments', [CommentController::class, 'index'])->name('comments.index');
    Route::post('/comments', [CommentController::class, 'store'])->name('comments.store');

    /* Модерация комментариев (ЛР9) — объявлена ДО /comments/{comment}, иначе
       маршрут-плейсхолдер перехватил бы /comments/moderation. */
    Route::get('/comments/moderation', [CommentController::class, 'moderation'])->name('comments.moderation');
    Route::post('/comments/{comment}/approve', [CommentController::class, 'approve'])->name('comments.approve');
    Route::post('/comments/{comment}/reject', [CommentController::class, 'reject'])->name('comments.reject');

    Route::get('/comments/create', [CommentController::class, 'create'])->name('comments.create');
    Route::get('/comments/{comment}/edit', [CommentController::class, 'edit'])->name('comments.edit');
    Route::get('/comments/{comment}', [CommentController::class, 'show'])->name('comments.show');
    Route::put('/comments/{comment}', [CommentController::class, 'update'])->name('comments.update');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
});
