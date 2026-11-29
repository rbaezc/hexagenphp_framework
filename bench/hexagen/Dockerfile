FROM dunglas/frankenphp:1-php8.4-alpine

RUN install-php-extensions pdo_pgsql opcache zip
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-bench.ini

ARG HEXAGEN_APP_VERSION=^1.0
ENV APP_ENV=production APP_DEBUG=false \
    DB_DRIVER=pgsql DB_HOST=db DB_PORT=5432 DB_DATABASE=bench DB_USER=bench DB_PASSWORD=bench \
    WORKERS=4

# The base image ships a demo /app; start from an empty directory.
RUN rm -rf /app && mkdir /app
WORKDIR /app
RUN composer create-project "rbaezc/hexagen-app:${HEXAGEN_APP_VERSION}" . \
        --no-dev --no-interaction --prefer-dist \
 && composer dump-autoload --classmap-authoritative --no-dev

COPY hexagen/Bench src/Slices/Bench
RUN composer dump-autoload --classmap-authoritative --no-dev \
 && php hexaphp config:cache

COPY worker.Caddyfile /etc/frankenphp/Caddyfile
EXPOSE 8080
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
