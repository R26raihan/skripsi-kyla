# Stage 1: PHP 8.4 + Apache + Composer dependencies
FROM php:8.4-apache AS base

RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
        libonig-dev \
        libpq-dev \
        libzip-dev \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        pdo_pgsql \
        mbstring \
        bcmath \
        intl \
        zip \
        opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

RUN { \
        echo "opcache.enable=1"; \
        echo "opcache.memory_consumption=128"; \
        echo "opcache.interned_strings_buffer=16"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.validate_timestamps=0"; \
        echo "memory_limit=256M"; \
        echo "upload_max_filesize=20M"; \
        echo "post_max_size=25M"; \
    } > /usr/local/etc/php/conf.d/papiama-production.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy Laravel application (including docs/05-data-dummy for DummyDataSeeder)
COPY papiama/ ./

RUN composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader

# Stage 2: Build frontend assets (Tailwind CSS v4 + Vite) with full @source paths
FROM node:22-alpine AS assets
WORKDIR /app

COPY papiama/package.json papiama/package-lock.json ./
RUN npm ci

COPY papiama/resources ./resources
COPY papiama/app ./app
COPY papiama/vite.config.js ./
COPY --from=base /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN mkdir -p storage/framework/views && npm run build

# Stage 3: Final production image (PHP 8.4 + Apache serving /var/www/html/public)
FROM base

COPY --from=assets /app/public/build ./public/build
RUN rm -f public/hot

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

RUN mkdir -p storage/framework/sessions \
             storage/framework/views \
             storage/framework/cache/data \
             storage/logs \
             bootstrap/cache \
             database \
             /var/run/apache2 \
             /var/lock/apache2 \
             /var/log/apache2 \
    && touch /etc/apache2/ports.conf database/database.sqlite \
    && chown -R www-data:www-data storage bootstrap/cache database \
    && chmod -R 777 storage bootstrap/cache database /var/run/apache2 /var/lock/apache2 /var/log/apache2 \
    && chmod 666 /etc/apache2/ports.conf

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

ENV PORT=7860
EXPOSE 7860

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
