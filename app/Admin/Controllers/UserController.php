<?php

namespace App\Admin\Controllers;

use App\Models\User;
use Encore\Admin\Controllers\AdminController;
use Encore\Admin\Form;
use Encore\Admin\Grid;
use Encore\Admin\Show;

/**
 * Пользователи сайта (не путать с администраторами laravel-admin).
 */
class UserController extends AdminController
{
    protected $title = 'Пользователи';

    protected function grid()
    {
        $grid = new Grid(new User());
        $grid->model()->withCount(['uploads', 'comments'])->latest();

        $grid->column('id', 'ID')->sortable();
        $grid->column('name', 'Имя');
        $grid->column('email', 'Email');
        $grid->column('uploads_count', 'Файлов');
        $grid->column('comments_count', 'Комментариев');
        $grid->column('is_blocked', 'Заблокирован')->switch($this->states());
        $grid->column('created_at', 'Регистрация')->display(fn ($d) => $d ? date('d.m.Y', strtotime($d)) : '')->sortable();

        $grid->disableCreateButton(); // пользователи регистрируются сами

        $grid->filter(function (Grid\Filter $filter) {
            $filter->like('name', 'Имя');
            $filter->like('email', 'Email');
            $filter->equal('is_blocked', 'Заблокирован')->select([1 => 'Да', 0 => 'Нет']);
        });

        return $grid;
    }

    protected function detail($id)
    {
        $show = new Show(User::findOrFail($id));

        $show->field('id', 'ID');
        $show->field('name', 'Имя');
        $show->field('email', 'Email');
        $show->field('is_blocked', 'Заблокирован')->using([0 => 'Нет', 1 => 'Да']);
        $show->field('created_at', 'Регистрация');

        $show->uploads('Файлы пользователя', function (Grid $grid) {
            $grid->column('id', 'ID');
            $grid->column('title', 'Название');
            $grid->column('status', 'Статус')->using(\App\Models\Upload::STATUSES);
            $grid->column('downloads_count', 'Скачиваний');
            $grid->disableCreateButton();
            $grid->disableActions();
        });

        return $show;
    }

    protected function form()
    {
        $form = new Form(new User());

        $form->display('id', 'ID');
        $form->text('name', 'Имя')->rules('required|max:255');
        $form->email('email', 'Email')->updateRules(['required', 'email', 'unique:users,email,{{id}}']);
        $form->switch('is_blocked', 'Заблокирован')->states($this->states());

        return $form;
    }

    private function states(): array
    {
        return [
            'on' => ['value' => 1, 'text' => 'Да', 'color' => 'danger'],
            'off' => ['value' => 0, 'text' => 'Нет', 'color' => 'success'],
        ];
    }
}
