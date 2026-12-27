ARG PHP_VERSION=8.4
FROM php:${PHP_VERSION}-cli-bookworm

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        curl \
        git \
        libicu-dev \
        libzip-dev \
        openssh-client \
        procps \
        unzip \
        zip \
    && docker-php-ext-install bcmath intl pcntl zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN printf "memory_limit=512M\n" \
    > /usr/local/etc/php/conf.d/zz-nadoswap.ini
