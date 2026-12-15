<?php

namespace App\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Download;
use App\Models\Upload;
use App\Models\User;
use Encore\Admin\Layout\Content;
use Encore\Admin\Layout\Row;
use Encore\Admin\Widgets\Box;
use Encore\Admin\Widgets\InfoBox;
use Encore\Admin\Widgets\Table;

class HomeController extends Controller
{
    public function index(Content $content)
    {
        return $content
            ->title('Файлообменник')
            ->description('Статистика')
            ->row(function (Row $row) {
                $row->column(3, new InfoBox('Пользователей', 'users', 'aqua', admin_url('users'), User::count()));
                $row->column(3, new InfoBox('Файлов', 'file', 'green', admin_url('uploads'), Upload::count()));
                $row->column(3, new InfoBox(
                    'Ждут модерации', 'clock-o', 'yellow',
                    admin_url('uploads?status=' . Upload::STATUS_PENDING),
                    Upload::where('status', Upload::STATUS_PENDING)->count()
                ));
                $row->column(3, new InfoBox('Скачиваний', 'download', 'red', admin_url('uploads'), Download::count()));
            })
            ->row(function (Row $row) {
                // Последние файлы на модерации
                $pending = Upload::with('user')
                    ->where('status', Upload::STATUS_PENDING)
                    ->latest()->take(10)->get()
                    ->map(fn (Upload $u) => [
                        $u->id,
                        e($u->title),
                        e($u->user->name),
                        $u->human_size,
                        $u->created_at->format('d.m.Y H:i'),
                        '<a href="' . admin_url("uploads/{$u->id}/edit") . '">проверить</a>',
                    ])->all();

                $row->column(8, new Box('Ожидают модерации',
                    new Table(['ID', 'Название', 'Автор', 'Размер', 'Загружен', ''], $pending)));

                // Самые скачиваемые
                $top = Upload::orderByDesc('downloads_count')->take(5)->get()
                    ->map(fn (Upload $u) => [e($u->title), $u->downloads_count])->all();

                $row->column(4, new Box('Топ скачиваний', new Table(['Файл', '⬇'], $top)));
            })
            ->row(function (Row $row) {
                $row->column(12, new Box('Комментарии',
                    'Всего: ' . Comment::count() . ', скрыто: ' . Comment::where('is_approved', false)->count()));
            });
    }
}
