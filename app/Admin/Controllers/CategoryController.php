<?php

namespace App\Admin\Controllers;

use App\Models\Category;
use Encore\Admin\Controllers\AdminController;
use Encore\Admin\Form;
use Encore\Admin\Grid;
use Encore\Admin\Show;

class CategoryController extends AdminController
{
    protected $title = 'Категории';

    protected function grid()
    {
        $grid = new Grid(new Category());
        $grid->model()->withCount('uploads');

        $grid->column('id', 'ID')->sortable();
        $grid->column('name', 'Название')->editable();
        $grid->column('slug', 'Slug');
        $grid->column('uploads_count', 'Файлов');
        $grid->column('created_at', 'Создана')->display(fn ($d) => $d ? date('d.m.Y', strtotime($d)) : '');

        $grid->filter(fn (Grid\Filter $filter) => $filter->like('name', 'Название'));

        return $grid;
    }

    protected function detail($id)
    {
        $show = new Show(Category::findOrFail($id));

        $show->field('id', 'ID');
        $show->field('name', 'Название');
        $show->field('slug', 'Slug');
        $show->field('description', 'Описание');
        $show->field('created_at', 'Создана');

        return $show;
    }

    protected function form()
    {
        $form = new Form(new Category());

        $form->text('name', 'Название')->rules('required|max:100');
        $form->text('slug', 'Slug')
            ->creationRules(['nullable', 'max:120', 'alpha_dash', 'unique:categories,slug'])
            ->updateRules(['nullable', 'max:120', 'alpha_dash', 'unique:categories,slug,{{id}}'])
            ->help('Латиница для адреса. Если оставить пустым — сформируется из названия');
        $form->textarea('description', 'Описание')->rows(3);

        return $form;
    }
}
