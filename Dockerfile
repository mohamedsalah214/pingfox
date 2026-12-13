FROM php:8.3-cli-bookworm

# ping for ICMP checks, intl/zip for Laravel & Composer
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip iputils-ping libicu-dev libzip-dev \
    && docker-php-ext-install intl zip pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && chmod +x docker/entrypoint.sh

ENV APP_ENV=production \
    APP_DEBUG=false \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/storage/database/raqib.sqlite \
    PHP_CLI_SERVER_WORKERS=4

EXPOSE 8000

ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
