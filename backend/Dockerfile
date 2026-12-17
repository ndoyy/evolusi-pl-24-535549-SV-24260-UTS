# =============================================================================
# Backend Laravel: versi dikunci, varian kecil (alpine), TIDAK berjalan sebagai root.
# Dua tahap: alat build (composer, unzip) tidak ikut ke image yang dijalankan.
# =============================================================================

# ---- Dasar bersama: versi PHP dikunci (bukan latest), varian alpine ----------
# 8.4.27 sudah memuat patch CVE-2026-109618 dan CVE-2026-109619.
FROM php:8.4.27-cli-alpine3.24 AS base

RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && docker-php-ext-install pdo_mysql \
    && apk del .build-deps


# ---- Tahap build: pasang dependensi ------------------------------------------
FROM base AS build

RUN apk add --no-cache unzip
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-scripts --no-interaction

COPY . .

RUN rm -f bootstrap/cache/*.php \
    && composer dump-autoload --optimize --no-dev --no-scripts \
    && php artisan package:discover --ansi \
    && mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions \
                storage/framework/views bootstrap/cache


# ---- Tahap akhir: yang benar-benar dijalankan --------------------------------
FROM base AS runtime

WORKDIR /app

COPY --from=build /app /app
COPY --from=build --chown=www-data:www-data /app/storage /app/storage
COPY --from=build --chown=www-data:www-data /app/bootstrap/cache /app/bootstrap/cache

USER www-data

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1:8000/health') === false ? 1 : 0);"

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]