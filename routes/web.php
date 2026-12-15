<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Маршруты сайта «Файлообменник»
| Маршруты админ-панели — в app/Admin/routes.php (laravel-admin)
|--------------------------------------------------------------------------
*/

// Главная = каталог файлов
Route::get('/', [UploadController::class, 'index'])->name('home');

// Вход, регистрация, сброс пароля (Laravel UI)
Auth::routes();

// После входа Laravel UI перенаправляет на /home — отправляем в «Мои файлы»
Route::redirect('/home', '/my-files');

// Только для авторизованных пользователей
Route::middleware('auth')->group(function () {
    Route::get('/my-files', [UploadController::class, 'my'])->name('uploads.my');

    // create, store, edit, update, destroy
    Route::resource('files', UploadController::class)
        ->parameters(['files' => 'upload'])
        ->names('uploads')
        ->except(['index', 'show']);

    Route::post('/files/{upload}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('/files/{upload}/rate', [RatingController::class, 'store'])->name('ratings.store');
});

// Доступно и гостям: каталог, просмотр, скачивание
Route::resource('files', UploadController::class)
    ->parameters(['files' => 'upload'])
    ->names('uploads')
    ->only(['index', 'show']);

Route::get('/files/{upload}/download', [UploadController::class, 'download'])->name('uploads.download');
