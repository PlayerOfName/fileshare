<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Тестовые данные: php artisan db:seed
 * (данные можно также добавить вручную через phpMyAdmin)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect([
            ['name' => 'Документы', 'slug' => 'documents', 'description' => 'Тексты, таблицы, презентации'],
            ['name' => 'Изображения', 'slug' => 'images', 'description' => 'Фото, картинки, иконки'],
            ['name' => 'Архивы', 'slug' => 'archives', 'description' => 'ZIP, RAR, 7z'],
            ['name' => 'Аудио и видео', 'slug' => 'media', 'description' => 'Музыка, подкасты, ролики'],
            ['name' => 'Учебные материалы', 'slug' => 'study', 'description' => 'Лекции, методички, конспекты'],
        ])->map(fn ($c) => Category::updateOrCreate(['slug' => $c['slug']], $c));

        $user = User::updateOrCreate(
            ['email' => 'user@example.com'],
            ['name' => 'Иван Петров', 'password' => 'password'] // пароль хешируется (cast 'hashed')
        );

        $second = User::updateOrCreate(
            ['email' => 'anna@example.com'],
            ['name' => 'Анна Смирнова', 'password' => 'password']
        );

        // Несколько демонстрационных текстовых файлов
        $samples = [
            ['Конспект по Laravel', 'study', Upload::STATUS_APPROVED, "Маршруты, контроллеры, миграции, Blade."],
            ['Список литературы', 'documents', Upload::STATUS_APPROVED, "1. Документация Laravel\n2. PHP: The Right Way"],
            ['Черновик отчёта', 'documents', Upload::STATUS_PENDING, "Черновик, ждёт проверки модератором."],
        ];

        foreach ($samples as $i => [$title, $slug, $status, $content]) {
            $path = 'uploads/sample-' . ($i + 1) . '.txt';
            Storage::disk('local')->put($path, $content);

            $upload = Upload::firstOrCreate(
                ['path' => $path],
                [
                    'user_id' => $user->id,
                    'category_id' => $categories->firstWhere('slug', $slug)->id,
                    'title' => $title,
                    'description' => 'Демонстрационный файл для проверки работы приложения.',
                    'original_name' => \Illuminate\Support\Str::slug($title) . '.txt',
                    'mime_type' => 'text/plain',
                    'extension' => 'txt',
                    'size' => strlen($content),
                    'status' => $status,
                    'is_public' => true,
                ]
            );

            if ($status === Upload::STATUS_APPROVED) {
                $upload->comments()->firstOrCreate(
                    ['user_id' => $second->id],
                    ['body' => 'Спасибо, очень полезно!']
                );
                $upload->ratings()->updateOrCreate(['user_id' => $second->id], ['value' => 5 - $i]);
            }
        }
    }
}
