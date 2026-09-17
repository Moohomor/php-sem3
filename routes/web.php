<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\MainController;

Route::get('/', [MainController::class, 'index'])->name('home');

Route::get('/about', function () {
    return view('about');
})->name('about');

Route::get('/contacts', function () {
    $contacts = [
        'Email' => 'info@example.com',
        'Телефон' => '+7 (999) 123-45-67',
        'Адрес' => 'г. Москва, ул. Примерная, д. 1',
        'Группа' => 'ИП-21',
        'ФИО' => 'Иванов Иван Иванович',
    ];
    return view('contacts', compact('contacts'));
})->name('contacts');

Route::get('/gallery/{id}', [MainController::class, 'gallery'])->name('gallery');

Route::get('/signin', [AuthController::class, 'create'])->name('signin');
Route::post('/signin', [AuthController::class, 'registration'])->name('signin.register');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/news', [ArticleController::class, 'index'])->name('news');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/news/create', [ArticleController::class, 'create'])->name('news.create');
    Route::post('/news', [ArticleController::class, 'store'])->name('news.store');
    Route::get('/news/{article}/edit', [ArticleController::class, 'edit'])->name('news.edit');
    Route::put('/news/{article}', [ArticleController::class, 'update'])->name('news.update');
    Route::delete('/news/{article}', [ArticleController::class, 'destroy'])->name('news.destroy');
});

Route::get('/news/{article}', [ArticleController::class, 'show'])->name('news.show');

Route::resource('comments', CommentController::class);
