FROM dunglas/frankenphp:1-php8.4-alpine

RUN install-php-extensions pdo_pgsql opcache zip pcntl intl
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-bench.ini

ARG LARAVEL_VERSION=^12.0
ENV APP_ENV=production APP_DEBUG=false \
    DB_CONNECTION=pgsql DB_HOST=db DB_PORT=5432 DB_DATABASE=bench DB_USERNAME=bench DB_PASSWORD=bench \
    SESSION_DRIVER=array CACHE_STORE=array QUEUE_CONNECTION=sync \
    OCTANE_SERVER=frankenphp WORKERS=4

# The base image ships a demo /app; start from an empty directory.
RUN rm -rf /app && mkdir /app
WORKDIR /app
# --no-scripts: the skeleton's post-create scripts migrate a SQLite file; we only need the key.
RUN composer create-project "laravel/laravel:${LARAVEL_VERSION}" . --no-dev --no-interaction --prefer-dist --no-scripts \
 && cp .env.example .env \
 && composer require laravel/octane:^2.0 --no-interaction --update-no-dev \
 && php artisan key:generate --force \
 && php artisan octane:install --server=frankenphp --no-interaction

COPY laravel/Item.php app/Models/Item.php
COPY laravel/BenchController.php app/Http/Controllers/BenchController.php
COPY laravel/bench.php routes/bench.php
COPY laravel/patch.php /tmp/patch.php
RUN php /tmp/patch.php \
 && composer dump-autoload --classmap-authoritative --no-dev \
 && php artisan optimize

EXPOSE 8080
CMD ["sh", "-c", "php artisan octane:frankenphp --host=0.0.0.0 --port=8080 --workers=${WORKERS} --max-requests=500 --log-level=error"]
