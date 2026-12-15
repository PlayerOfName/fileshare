FROM php:8.3-apache-bookworm AS base
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libpq-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev libxml2-dev libicu-dev && docker-php-ext-configure gd --with-freetype --with-jpeg && docker-php-ext-install -j2 pdo_pgsql pdo_mysql zip gd mbstring bcmath intl opcache && a2enmod rewrite headers && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
FROM base AS build
ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /app
RUN composer create-project laravel/laravel:10.* . --no-install --no-interaction --no-scripts && composer config audit.block-insecure false && composer require laravel/ui:^4.0 encore/laravel-admin:^1.8 doctrine/dbal:^3.0 league/flysystem-aws-s3-v3:^3.0 --no-interaction --no-scripts --no-progress && php artisan package:discover && php artisan ui bootstrap --auth && php artisan vendor:publish --provider='Encore\Admin\AdminServiceProvider' --force
RUN if ! find database/migrations -iname '*admin*' | grep -q .; then cp vendor/encore/laravel-admin/database/migrations/*.php database/migrations/; fi
COPY app/ app/
COPY database/ database/
COPY resources/ resources/
COPY routes/ routes/
COPY deploy/ deploy/
RUN php deploy/configure.php \
    && rm -f bootstrap/cache/*.php \
    && composer install --no-dev --optimize-autoloader --no-interaction --no-scripts \
    && rm -f bootstrap/cache/*.php \
    && php artisan package:discover --ansi \
    && rm -f .env \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views
FROM node:22-bookworm-slim AS frontend
WORKDIR /app
COPY --from=build /app/package.json /app/vite.config.js ./
COPY --from=build /app/resources ./resources
RUN npm install --no-audit --no-fund && npm run build
FROM base AS runtime
WORKDIR /var/www/html
COPY --from=build /app/ ./
COPY --from=frontend /app/public/build ./public/build
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/php.ini /usr/local/etc/php/conf.d/fileshare.ini
COPY deploy/start.sh /usr/local/bin/fileshare-start
RUN chmod +x /usr/local/bin/fileshare-start && chown -R www-data:www-data storage bootstrap/cache && rm -f /etc/apache2/ports.conf && touch /etc/apache2/ports.conf
EXPOSE 10000
CMD ["/usr/local/bin/fileshare-start"]
