<?php

use Illuminate\Routing\Router;

Admin::routes();

Route::group([
    'prefix'     => config('admin.route.prefix'),
    'namespace'  => config('admin.route.namespace'),
    'middleware' => config('admin.route.middleware'),
    'as'         => config('admin.route.prefix') . '.',
], function (Router $router) {

    // Панель со статистикой
    $router->get('/', 'HomeController@index')->name('home');

    // Модерация файлов + скачивание файла администратором (в т.ч. неодобренного)
    $router->get('uploads/{id}/download', 'UploadController@download')->name('uploads.download');
    $router->resource('uploads', UploadController::class);

    $router->resource('categories', CategoryController::class);
    $router->resource('comments', CommentController::class);
    $router->resource('users', UserController::class);
});
