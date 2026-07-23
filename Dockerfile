FROM php:8.2-apache-bookworm

ARG APP_DIR=/var/www/html

ENV APACHE_DOCUMENT_ROOT=${APP_DIR}/public \
    COMPOSER_ALLOW_SUPERUSER=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libonig-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j$(nproc) \
        mbstring \
        opcache \
        pdo_mysql \
        zip \
    && a2enmod rewrite headers expires \
    && sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' \
        /etc/apache2/sites-available/*.conf \
        /etc/apache2/apache2.conf \
        /etc/apache2/conf-available/*.conf \
    && rm -rf /var/lib/apt/lists/*

WORKDIR ${APP_DIR}

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader \
    --prefer-dist

COPY --chown=www-data:www-data . .
COPY docker/php.ini /usr/local/etc/php/conf.d/99-resep-fixer.ini
COPY docker/entrypoint.sh /usr/local/bin/resep-fixer-entrypoint

RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/testing \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && rm -f bootstrap/cache/*.php

RUN composer dump-autoload \
        --no-dev \
        --no-interaction \
        --no-scripts \
        --optimize

RUN php artisan package:discover --ansi

RUN chmod +x /usr/local/bin/resep-fixer-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1/login') === false ? 1 : 0);"

ENTRYPOINT ["resep-fixer-entrypoint"]
CMD ["apache2-foreground"]
