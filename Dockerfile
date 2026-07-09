# syntax=docker/dockerfile:1

# =============================================================================
# Stage 1 — build the frontend assets (Vite / React / Tailwind)
# =============================================================================
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

# =============================================================================
# Stage 2 — application runtime (PHP-FPM + nginx via supervisor)
# =============================================================================
FROM php:8.4-fpm-alpine AS app

# System packages + PHP extensions (install-php-extensions pulls the right
# system libs automatically).
COPY --from=mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/bin/
RUN apk add --no-cache nginx supervisor bash \
    && install-php-extensions \
        pdo_mysql \
        pdo_sqlite \
        intl \
        zip \
        gd \
        bcmath \
        pcntl \
        exif \
        redis \
        opcache

# Composer binary.
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies first (better layer caching).
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# Application source + built assets.
COPY . .
COPY --from=assets /app/public/build ./public/build
# Build the optimized autoloader (also runs package discovery).
RUN composer dump-autoload --optimize --no-dev

# Runtime config.
COPY docker/php.ini /usr/local/etc/php/conf.d/zzz-app.ini
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint \
    && mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache database

EXPOSE 80

ENTRYPOINT ["entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
