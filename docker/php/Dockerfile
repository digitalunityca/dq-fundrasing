FROM php:8.5-fpm-alpine

# System libraries for the PHP extensions below, plus tools used in dev.
RUN apk add --no-cache \
        bash zsh git unzip mysql-client \
        icu-libs libzip libpng libjpeg-turbo libwebp freetype \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS linux-headers icu-dev libzip-dev libpng-dev libjpeg-turbo-dev libwebp-dev freetype-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql bcmath exif gd intl pcntl zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/zz-app.ini

# zsh as the default shell: `docker compose exec app zsh`
RUN sed -i 's#^\(root:.*:\)/bin/sh$#\1/bin/zsh#' /etc/passwd \
    && sed -i 's#^\(www-data:.*:\)/sbin/nologin$#\1/bin/zsh#' /etc/passwd
ENV SHELL=/bin/zsh
COPY zshrc /root/.zshrc

WORKDIR /var/www/html
