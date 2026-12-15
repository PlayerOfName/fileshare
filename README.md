# FileShare — развёртывание на Render

Исходный проект из fileshare.zip (Laravel 10, Laravel UI, encore/laravel-admin). Исходная инструкция сохранена в README-original.md. Dockerfile автоматически создаёт отсутствующее ядро Laravel, устанавливает зависимости, генерирует формы авторизации и собирает Bootstrap/Vite. На компьютере не нужны PHP, Composer или Node.js. Это сборочный комплект, а не архив с установленным vendor. Версии зависимостей разрешаются при сборке, lock-файлы пока не зафиксированы.

## 1. GitHub (Windows)
Распакуйте архив в отдельную папку, откройте её в PowerShell. В текущей папке должен находиться Dockerfile (`dir -Force`). Создайте пустой приватный репозиторий на https://github.com/new, без README и .gitignore. Выполните:

```powershell
git init
git branch -M main
git add .
git status
git commit -m "Prepare FileShare for Render"
git remote add origin https://github.com/USERNAME/fileshare.git
git push -u origin main
```
Если Git просит имя и email, задайте `git config --global user.name "Your Name"` и `git config --global user.email "your-email"`. Не публикуйте .env и ключи.

## 2. База данных
В https://dashboard.render.com создайте New → Postgres, регион Frankfurt, бесплатный план при наличии. Скопируйте внутренний hostname, database, username, password и port. Бесплатная БД Render ограничена по сроку; перед истечением сделайте резервную копию. Альтернатива — внешний PostgreSQL (например Neon, с DB_SSLMODE=require при необходимости). Не используйте MySQL-строку подключения в PostgreSQL.

## 3. Web Service
New → Web Service → подключите GitHub → выберите репозиторий. Runtime Docker, branch main, region Frankfurt, plan Free, Dockerfile ./Dockerfile, root directory пустой. Либо New → Blueprint с render.yaml (база создаётся отдельно). Укажите переменные в Environment до первого запуска:

| Ключ | Значение |
|---|---|
| APP_NAME | FileShare |
| APP_ENV | production |
| APP_DEBUG | false |
| APP_KEY | уникальный ключ, см. ниже |
| APP_URL | фактический https://имя.onrender.com |
| DB_CONNECTION | pgsql |
| DB_HOST | внутренний hostname базы |
| DB_PORT | 5432 |
| DB_DATABASE | имя базы |
| DB_USERNAME | пользователь базы |
| DB_PASSWORD | пароль базы |
| ADMIN_PASSWORD | уникальный пароль администратора, минимум 16 символов |
| SESSION_DRIVER | cookie |
| SESSION_SECURE_COOKIE | true |
| CACHE_DRIVER | file |
| LOG_CHANNEL | stderr |
| MAIL_MAILER | log |
| FILESYSTEM_DISK | local (только демонстрация) |

Создайте APP_KEY в PowerShell (не публикуйте вывод):
```powershell
$b = New-Object byte[] 32
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
$rng.GetBytes($b)
'base64:' + [Convert]::ToBase64String($b)
$rng.Dispose()
```
Не меняйте APP_KEY при обычном обновлении. Нажмите Deploy. Render сам выдаёт HTTPS. При старте выполняются миграции и безопасный начальный сидер без тестовых пользователей. Админ: /admin, логин admin, пароль ADMIN_PASSWORD. При повторном запуске пароль существующего администратора не перезаписывается; меняйте его через панель.

## 4. Постоянное хранилище (опционально, рекомендуется)
Локальные файлы бесплатного Render теряются при перезапуске/деплое. Для Cloudflare R2 создайте приватный bucket и ограниченный токен с доступом на чтение/запись объектов только этого bucket. В Environment задайте FILESYSTEM_DISK=s3, AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_BUCKET, AWS_DEFAULT_REGION=auto, AWS_ENDPOINT=https://ACCOUNT_ID.r2.cloudflarestorage.com, AWS_USE_PATH_STYLE_ENDPOINT=true. Не включайте публичный доступ к bucket. Скачивание выполняется через контроллер с исходной проверкой прав. Настройте хранилище до загрузки файлов: переключение диска не переносит старые объекты. Проверьте актуальные тарифы и возможные расходы R2.

## 5. Проверка
Откройте /, /register, /login, /admin. Зарегистрируйте пользователя, загрузите небольшой .txt, одобрите через админ-панель, скачайте как гость, проверьте комментарии и оценки. После повторного деплоя проверьте сохранность БД и файлов (для S3). Почта в режиме log, реальное восстановление пароля требует настройки SMTP. При ошибке смотрите Render → Logs; при ошибке сборки — Events → Deploy logs. Обновления: git add ., git commit, git push.

## Ограничения и статус проверки
PHP-файлы проверены php -l, скрипт запуска — sh -n. Сборка Docker и интеграционные тесты не выполнялись: в среде подготовки отсутствуют Docker, Composer и доступ к сети. Совместимость Laravel-admin с разрешёнными версиями зависимостей, публикацию его миграций и работу PostgreSQL необходимо проверить по логам первого деплоя. Laravel 10 и исходная админ-панель устарели; Composer в сборке явно разрешает установку версий с известными advisories ради сохранения исходного учебного стека. Это не безопасная конфигурация для публичной эксплуатации: используйте только для закрытой учебной демонстрации без реальных личных данных, затем обновите стек и проведите аудит. Бесплатные планы могут менять условия, спать и иметь лимиты. Проект не опубликован и не развёрнут автоматически.
