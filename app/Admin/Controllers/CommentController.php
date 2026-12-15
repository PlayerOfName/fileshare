<?php

namespace App\Admin\Controllers;

use App\Models\Comment;
use Encore\Admin\Controllers\AdminController;
use Encore\Admin\Form;
use Encore\Admin\Grid;
use Encore\Admin\Show;

/**
 * Модерация комментариев: скрыть / показать / удалить.
 */
class CommentController extends AdminController
{
    protected $title = 'Комментарии';

    protected function grid()
    {
        $grid = new Grid(new Comment());
        $grid->model()->with(['user', 'upload'])->latest();

        $grid->column('id', 'ID')->sortable();
        $grid->column('upload.title', 'Файл');
        $grid->column('user.name', 'Автор');
        $grid->column('body', 'Текст')->limit(80);
        $grid->column('is_approved', 'Показан')->switch($this->states());
        $grid->column('created_at', 'Дата')->display(fn ($d) => $d ? date('d.m.Y H:i', strtotime($d)) : '')->sortable();

        $grid->disableCreateButton();

        $grid->filter(function (Grid\Filter $filter) {
            $filter->like('body', 'Текст');
            $filter->equal('is_approved', 'Показан')->select([1 => 'Да', 0 => 'Нет']);
            $filter->like('user.name', 'Автор');
        });

        return $grid;
    }

    protected function detail($id)
    {
        $show = new Show(Comment::with(['user', 'upload'])->findOrFail($id));

        $show->field('id', 'ID');
        $show->field('upload_id', 'Файл')->as(function () {
            return $this->upload->title ?? '';
        });
        $show->field('user_id', 'Автор')->as(function () {
            return $this->user->name ?? '';
        });
        $show->field('body', 'Текст');
        $show->field('is_approved', 'Показан')->using([0 => 'Нет', 1 => 'Да']);
        $show->field('created_at', 'Дата');

        return $show;
    }

    protected function form()
    {
        $form = new Form(new Comment());

        $form->textarea('body', 'Текст')->rules('required|max:1000');
        $form->switch('is_approved', 'Показан')->states($this->states());

        return $form;
    }

    private function states(): array
    {
        return [
            'on' => ['value' => 1, 'text' => 'Да', 'color' => 'success'],
            'off' => ['value' => 0, 'text' => 'Нет', 'color' => 'danger'],
        ];
    }
}
