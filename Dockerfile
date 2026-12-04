# Stage 1: Frontend build
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY resources/ ./resources/
COPY public/ ./public/
COPY vite.config.js ./
RUN npm run build

# Stage 2: Single-Container PHP-FPM + Nginx application
FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
    git \
    curl \
    nginx \
    libpng-dev \
    libzip-dev \
    oniguruma-dev \
    postgresql-dev \
    zip \
    unzip

RUN docker-php-ext-install \
    pdo_pgsql \
    pgsql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip \
    opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts

COPY . .
COPY --from=frontend /app/public/build ./public/build
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf

RUN mkdir -p /run/nginx \
    && rm -f /var/www/html/public/hot \
    && composer dump-autoload --optimize --no-dev \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=5s --start-period=15s --retries=3 CMD curl -fsS http://127.0.0.1:8080/up || exit 1
CMD ["sh", "-c", "php-fpm -D && exec nginx -g 'daemon off;'"]
