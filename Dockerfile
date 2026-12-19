# Smile IT Center — image untuk deploy cloud (Render, Railway, Fly, dll).
# Untuk server kantor tetap pakai docs/INSTALASI-DEPLOYMENT.md (Laragon / Nginx).

# 1) Build aset tampilan (Tailwind + Alpine) — tidak perlu Node di komputer kamu
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY app ./app
RUN npm run build

# 2) Dependensi PHP
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

# 3) Aplikasi: PHP 8.3 + Apache
FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libzip-dev libpng-dev libicu-dev libsqlite3-dev \
    && docker-php-ext-install pdo_mysql pdo_sqlite zip gd intl bcmath \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
    && printf "upload_max_filesize=20M\npost_max_size=100M\nmemory_limit=256M\nexpose_php=Off\n" > /usr/local/etc/php/conf.d/smileit.ini

WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build
COPY docker/start.sh /usr/local/bin/start-smileit
RUN mkdir -p storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache database \
    && php artisan package:discover --ansi \
    && chmod +x /usr/local/bin/start-smileit \
    && chown -R www-data:www-data storage bootstrap/cache database

EXPOSE 10000
CMD ["start-smileit"]
