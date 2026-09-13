<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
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

Route::get('/news', [ArticleController::class, 'index'])->name('news');
