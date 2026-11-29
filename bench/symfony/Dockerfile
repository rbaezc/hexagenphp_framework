FROM dunglas/frankenphp:1-php8.4-alpine

RUN install-php-extensions pdo_pgsql opcache zip intl
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-bench.ini

ARG SYMFONY_VERSION=7.4.*
ENV APP_ENV=prod APP_DEBUG=0 \
    DATABASE_URL="postgresql://bench:bench@db:5432/bench?serverVersion=16&charset=utf8" \
    WORKERS=4

# The base image ships a demo /app; start from an empty directory.
RUN rm -rf /app && mkdir /app
WORKDIR /app
RUN composer create-project "symfony/skeleton:${SYMFONY_VERSION}" . --no-interaction --prefer-dist \
 && composer config extra.symfony.docker false \
 && composer require symfony/orm-pack runtime/frankenphp-symfony --no-interaction --update-no-dev

# Set after the runtime package is installed; Composer scripts boot the kernel.
ENV APP_RUNTIME="Runtime\FrankenPhpSymfony\Runtime"

COPY symfony/Item.php src/Entity/Item.php
COPY symfony/BenchController.php src/Controller/BenchController.php
RUN composer dump-env prod \
 && composer dump-autoload --classmap-authoritative --no-dev \
 && php bin/console cache:clear \
 && php bin/console cache:warmup

COPY worker.Caddyfile /etc/frankenphp/Caddyfile
EXPOSE 8080
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
