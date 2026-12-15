# Файлообменник на Laravel 10

Учебное веб-приложение (практическое задание, тема № 6 «Файлообменник»).

Пользователи регистрируются, загружают файлы, получают ссылку для скачивания,
комментируют и оценивают чужие файлы. Администратор в панели laravel-admin
модерирует файлы и комментарии, ведёт категории и блокирует пользователей.

Стек: PHP 8.1+, Laravel 10, MySQL (XAMPP) или PostgreSQL, Laravel UI (Bootstrap 5), encore/laravel-admin.

---

## Что лежит в архиве

Архив содержит только файлы, написанные для проекта. Их копируют поверх
свежего проекта Laravel 10 (шаги ниже). Совпадающие файлы нужно заменить.

```
app/
  Admin/                       ← админ-панель (laravel-admin)
    bootstrap.php
    routes.php
    Controllers/HomeController.php      статистика
    Controllers/UploadController.php    модерация файлов
    Controllers/CategoryController.php  категории
    Controllers/CommentController.php   модерация комментариев
    Controllers/UserController.php      пользователи, блокировка
  Http/Controllers/
    UploadController.php       ← контроллер ресурса «Файлы» + скачивание
    CommentController.php
    RatingController.php
  Http/Requests/               ← валидация форм загрузки и редактирования
  Models/                      ← User, Category, Upload, Comment, Rating, Download
  Policies/UploadPolicy.php    ← права доступа
  Providers/AppServiceProvider.php
database/
  migrations/                  ← 6 миграций
  seeders/DatabaseSeeder.php   ← тестовые категории, пользователи, файлы
  seeders/AdminMenuSeeder.php  ← пункты меню админки
resources/views/
  layouts/app.blade.php        ← общий макет
  uploads/                     ← index, show, create, edit, my, _form
routes/web.php                 ← маршруты сайта
.env.example
```

---

## Установка по этапам задания

### Этап 2. Окружение

Установите:

- **XAMPP** с PHP 8.1 или новее (Apache + MySQL): https://www.apachefriends.org
- **Composer**: https://getcomposer.org
- **Node.js** LTS: https://nodejs.org
- **Git**: https://git-scm.com

Проверка в терминале:

```bash
php -v
composer -V
node -v
npm -v
git --version
```

В `php.ini` (XAMPP → Apache → Config → PHP (php.ini)) раскомментируйте
`extension=fileinfo` и `extension=zip`, а также увеличьте лимиты загрузки:

```ini
upload_max_filesize = 25M
post_max_size = 30M
```

### Этап 3. База данных

phpMyAdmin (http://localhost/phpmyadmin) → «Создать БД» → имя `fileshare`,
сравнение `utf8mb4_unicode_ci`.

Для PostgreSQL: в pgAdmin создайте базу `fileshare`.

### Этап 4. Разворачивание проекта через Composer

```bash
composer create-project laravel/laravel:^10.0 fileshare
cd fileshare
```

### Этап 5. Окружение проекта (.env)

Откройте `.env` и пропишите (пример — в `.env.example` из архива):

```env
APP_NAME="Файлообменник"
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fileshare
DB_USERNAME=root
DB_PASSWORD=
```

В `config/app.php` поменяйте `'timezone' => 'Europe/Moscow'` и `'locale' => 'ru'`.

Русские сообщения валидации (необязательно):

```bash
composer require laravel-lang/common --dev
php artisan lang:add ru
```

### Этап 8 (начало). Laravel UI и авторизация

Ставим заранее, потому что пакет создаёт шаблоны, которые потом дополняются файлами из архива:

```bash
composer require laravel/ui
php artisan ui bootstrap --auth
npm install
npm run build
```

### Копирование файлов проекта

Скопируйте содержимое архива в папку `fileshare` и согласитесь на замену
(`app/Models/User.php`, `routes/web.php`, `resources/views/layouts/app.blade.php`,
`app/Providers/AppServiceProvider.php`, `database/seeders/DatabaseSeeder.php`).

### Этап 6. Миграции и данные

```bash
php artisan migrate
php artisan db:seed      # тестовые данные (необязательно)
```

Данные можно добавить и вручную через phpMyAdmin: таблица `categories` →
«Вставить». Тестовые аккаунты после сидера: `user@example.com` / `password`
и `anna@example.com` / `password`.

### Этап 7. Контроллер ресурса

Контроллер уже есть в архиве. Его создавали командой:

```bash
php artisan make:controller UploadController --resource --model=Upload
```

Методы: `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`, плюс `my` и `download`.

### Этап 9. Маршрутизация

Все маршруты сайта находятся в `routes/web.php`. Посмотреть список можно так:

```bash
php artisan route:list --except-vendor
```

### Этап 10. Laravel-admin

```bash
composer require encore/laravel-admin:"1.*"
php artisan vendor:publish --provider="Encore\Admin\AdminServiceProvider"
php artisan admin:install
php artisan db:seed --class=AdminMenuSeeder
```

> Команда `admin:install` создаёт таблицы `admin_*` и администратора **admin / admin**.
> Если папка `app/Admin` уже скопирована из архива, команда сообщит
> «directory already exists». Так и должно быть, наши файлы сохранятся.

В `config/admin.php` можно поменять `'name'`, `'logo'` и `'locale' => 'ru'`.

### Запуск

```bash
php artisan serve
```

- Сайт: http://localhost:8000
- Админ-панель: http://localhost:8000/admin (admin / admin)

---

## Проверка функций

1. Зарегистрируйтесь, затем «Загрузить файл»: файл получает статус «На модерации».
2. Зайдите в `/admin` → «Файлы» и смените статус на «Одобрен» прямо в таблице.
3. Файл появляется в каталоге. Другой пользователь может скачать его, оставить комментарий и поставить оценку.
4. Если снять галочку «Показывать в каталоге», файл будет доступен только по ссылке `/files/{код}`.
5. В админке: скрыть комментарий, заблокировать пользователя (он теряет право загружать, комментировать и оценивать).

## Возможные проблемы

| Ошибка | Решение |
|---|---|
| `Vite manifest not found` | выполнить `npm run build` (или `npm run dev` в отдельном окне) |
| `413 / The file failed to upload` | увеличить `upload_max_filesize` и `post_max_size` в php.ini, перезапустить Apache |
| `SQLSTATE[HY000] [1049] Unknown database` | создать БД `fileshare` в phpMyAdmin |
| Нет пунктов меню в админке | `php artisan db:seed --class=AdminMenuSeeder` или добавить вручную в Admin → Menu |
| Ошибка `doctrine/dbal` при установке laravel-admin | `composer require doctrine/dbal:^3.0`, затем повторить |
