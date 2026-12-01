# Image PHP de développement local — calquée sur la prod HostMaria / 20i :
# PHP 8.3 + extensions courantes d'un hébergement mutualisé + pdo_mysql.
FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    libpng-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    freetype-dev \
    libzip-dev \
    oniguruma-dev \
    icu-dev \
    mysql-client \
    bash \
    git \
    curl \
    unzip

RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo \
        pdo_mysql \
        mysqli \
        gd \
        zip \
        mbstring \
        exif \
        pcntl \
        bcmath \
        intl \
        opcache

# Redis (cache / sessions en local uniquement)
RUN apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

RUN addgroup -g 1000 laravel && adduser -D -u 1000 -G laravel laravel

WORKDIR /var/www/html
USER laravel

EXPOSE 9000
CMD ["php-fpm"]
