<?php

namespace Database\Seeders;

use Encore\Admin\Auth\Database\Menu;
use Illuminate\Database\Seeder;

/**
 * Пункты меню админ-панели.
 * Запускать ПОСЛЕ php artisan admin:install:
 *   php artisan db:seed --class=AdminMenuSeeder
 * (пункты можно добавить и вручную: Admin → Menu)
 */
class AdminMenuSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['title' => 'Файлы', 'icon' => 'fa-file', 'uri' => 'uploads'],
            ['title' => 'Категории', 'icon' => 'fa-folder', 'uri' => 'categories'],
            ['title' => 'Комментарии', 'icon' => 'fa-comments', 'uri' => 'comments'],
            ['title' => 'Пользователи', 'icon' => 'fa-users', 'uri' => 'users'],
        ];

        $order = (int) Menu::max('order');

        foreach ($items as $item) {
            Menu::firstOrCreate(
                ['uri' => $item['uri']],
                $item + ['parent_id' => 0, 'order' => ++$order]
            );
        }

        // Переименуем стандартный пункт «Dashboard»
        Menu::where('uri', '/')->update(['title' => 'Панель']);
    }
}
