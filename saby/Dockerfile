# SABY images: backend (PHP-FPM) and frontend (Nginx).
# Build one target at a time, e.g.  docker build --target backend -t saby-backend .

# ---- PHP dependencies ----
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs

# ---- CSS / JS build ----
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npx vite build

# ---- Back-end server ----
FROM php:8.4-fpm-alpine AS backend
RUN apk add --no-cache mysql-client \
 && docker-php-ext-install pdo_mysql opcache \
 && { echo 'opcache.enable=1'; echo 'opcache.validate_timestamps=0'; echo 'expose_php=0'; } > /usr/local/etc/php/conf.d/saby.ini \
 && { echo '[www]'; echo 'clear_env = no'; } > /usr/local/etc/php-fpm.d/zz-saby.conf
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --no-dev --optimize --no-interaction \
 && php artisan package:discover --ansi \
 && chown -R www-data:www-data storage bootstrap/cache \
 && chmod +x docker/backend/entrypoint.sh
ENTRYPOINT ["docker/backend/entrypoint.sh"]
CMD ["php-fpm"]
EXPOSE 9000

# ---- Front-end server ----
FROM nginx:1.27-alpine AS frontend
COPY docker/frontend/default.conf /etc/nginx/conf.d/default.conf
COPY public /var/www/html/public
COPY --from=assets /app/public/build /var/www/html/public/build
EXPOSE 80
