# syntax=docker/dockerfile:1

# Development PHP-FPM image for Laravel.
# Structured so a future multi-stage production target can reuse the base stage.

FROM php:8.4-fpm-bookworm AS base

ARG WWWUSER=1000
ARG WWWGROUP=1000

ENV COMPOSER_ALLOW_SUPERUSER=0 \
    COMPOSER_HOME=/tmp/composer \
    WWWUSER=${WWWUSER} \
    WWWGROUP=${WWWGROUP}

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        curl \
        unzip \
        libzip-dev \
        libicu-dev \
        libpng-dev \
        libonig-dev \
        gettext-base \
        $PHPIZE_DEPS \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        bcmath \
        intl \
        zip \
        opcache \
        pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-plant-hire.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-plant-hire.conf.template
COPY docker/php/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN groupadd --force -g ${WWWGROUP} app \
    && useradd -ms /bin/bash --no-user-group -g ${WWWGROUP} -u ${WWWUSER} app \
    && mkdir -p /var/www/html /tmp/composer \
    && chown -R ${WWWUSER}:${WWWGROUP} /var/www/html /tmp/composer \
    && chmod +x /usr/local/bin/docker-entrypoint.sh \
    && envsubst < /usr/local/etc/php-fpm.d/zz-plant-hire.conf.template \
        > /usr/local/etc/php-fpm.d/zz-plant-hire.conf

WORKDIR /var/www/html

# php-fpm master starts as root and drops workers to WWWUSER/WWWGROUP.
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["php-fpm"]

FROM base AS development

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

EXPOSE 9000
