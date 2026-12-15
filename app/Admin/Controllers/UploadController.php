<?php

namespace App\Admin\Controllers;

use App\Models\Category;
use App\Models\Upload;
use Encore\Admin\Controllers\AdminController;
use Encore\Admin\Form;
use Encore\Admin\Grid;
use Encore\Admin\Show;
use Illuminate\Support\Facades\Storage;

/**
 * Модерация файлов: просмотр, смена статуса, редактирование, удаление.
 * Создан командой: php artisan admin:make UploadController --model=App\\Models\\Upload
 */
class UploadController extends AdminController
{
    protected $title = 'Файлы';

    protected function grid()
    {
        $grid = new Grid(new Upload());
        $grid->model()->with(['user', 'category'])->latest();

        $grid->column('id', 'ID')->sortable();
        $grid->column('title', 'Название')->limit(40);
        $grid->column('original_name', 'Файл')->display(function ($name) {
            $url = admin_url("uploads/{$this->id}/download");

            return '<a href="' . $url . '" title="Скачать">' . e($name) . '</a>';
        });
        $grid->column('size', 'Размер')->display(fn ($size) => Upload::formatBytes((int) $size))->sortable();
        $grid->column('user.name', 'Автор');
        $grid->column('category.name', 'Категория');

        // Смена статуса прямо из списка — это и есть модерация
        $grid->column('status', 'Статус')->editable('select', Upload::STATUSES);
        $grid->column('is_public', 'В каталоге')->switch($this->yesNo());
        $grid->column('downloads_count', 'Скачиваний')->sortable();
        $grid->column('created_at', 'Загружен')->display(fn ($d) => $d ? date('d.m.Y H:i', strtotime($d)) : '')->sortable();

        $grid->disableCreateButton(); // файлы загружают пользователи на сайте

        $grid->filter(function (Grid\Filter $filter) {
            $filter->disableIdFilter();
            $filter->like('title', 'Название');
            $filter->equal('status', 'Статус')->select(Upload::STATUSES);
            $filter->equal('category_id', 'Категория')->select(Category::pluck('name', 'id'));
            $filter->like('user.name', 'Автор');
        });

        return $grid;
    }

    protected function detail($id)
    {
        $show = new Show(Upload::findOrFail($id));

        $show->field('id', 'ID');
        $show->field('title', 'Название');
        $show->field('description', 'Описание');
        $show->field('original_name', 'Имя файла');
        $show->field('mime_type', 'MIME-тип');
        $show->field('size', 'Размер')->as(fn ($size) => Upload::formatBytes((int) $size));
        $show->field('status', 'Статус')->using(Upload::STATUSES);
        $show->field('moderation_comment', 'Комментарий модератора');
        $show->field('is_public', 'В каталоге')->using([0 => 'Нет', 1 => 'Да']);
        $show->field('downloads_count', 'Скачиваний');
        $show->field('token', 'Ссылка')->unescape()->as(function ($token) {
            $url = route('uploads.show', $token);

            return '<a href="' . $url . '" target="_blank">' . $url . '</a>';
        });
        $show->field('created_at', 'Загружен');

        $show->user('Автор', function (Show $user) {
            $user->field('name', 'Имя');
            $user->field('email', 'Email');
            $user->panel()->tools(fn ($tools) => $tools->disableEdit()->disableList()->disableDelete());
        });

        return $show;
    }

    protected function form()
    {
        $form = new Form(new Upload());

        $form->display('id', 'ID');
        $form->display('original_name', 'Имя файла');
        $form->text('title', 'Название')->rules('required|max:255');
        $form->textarea('description', 'Описание')->rows(4);
        $form->select('category_id', 'Категория')->options(Category::pluck('name', 'id'));
        $form->radio('status', 'Статус')->options(Upload::STATUSES)->default(Upload::STATUS_PENDING)->rules('required');
        $form->text('moderation_comment', 'Причина отклонения')
            ->help('Увидит автор, если файл отклонён');
        $form->switch('is_public', 'Показывать в каталоге')->states($this->yesNo());

        $form->tools(fn (Form\Tools $tools) => $tools->disableView());

        return $form;
    }

    /** Скачивание файла администратором */
    public function download($id)
    {
        $upload = Upload::findOrFail($id);
        abort_unless(Storage::disk('local')->exists($upload->path), 404);

        return Storage::disk('local')->download($upload->path, $upload->original_name);
    }

    private function yesNo(): array
    {
        return [
            'on' => ['value' => 1, 'text' => 'Да', 'color' => 'success'],
            'off' => ['value' => 0, 'text' => 'Нет', 'color' => 'default'],
        ];
    }
}
