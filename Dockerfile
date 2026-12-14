# One container runs everything: FrankenPHP (web), queue worker, scheduler
# and Reverb (WebSockets), all behind a single port.
#
#   docker run -d -p 8000:8000 -v pingfox:/app/storage ghcr.io/mohamedsalah214/pingfox

FROM dunglas/frankenphp:1-php8.3-bookworm

RUN install-php-extensions intl zip pcntl pdo_sqlite pdo_mysql pdo_pgsql opcache \
    && apt-get update \
    && apt-get install -y --no-install-recommends supervisor iputils-ping curl unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock* ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && cp docker/Caddyfile /etc/caddy/Caddyfile \
    && cp docker/supervisord.conf /etc/supervisor/conf.d/pingfox.conf \
    && chmod +x docker/entrypoint.sh

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_URL=http://localhost:8000 \
    APP_LOCALE=en \
    APP_FALLBACK_LOCALE=en \
    APP_TIMEZONE=UTC \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/storage/database/pingfox.sqlite \
    SESSION_DRIVER=database \
    CACHE_STORE=database \
    QUEUE_CONNECTION=database \
    BROADCAST_CONNECTION=reverb \
    PINGFOX_REALTIME=true \
    REVERB_HOST=127.0.0.1 \
    REVERB_PORT=8080 \
    REVERB_SCHEME=http \
    SERVER_NAME=:8000

EXPOSE 8000
VOLUME ["/app/storage"]

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8000/up || exit 1

ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["supervisord", "-c", "/etc/supervisor/supervisord.conf"]
