FROM php:8.5.13-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git libzip-dev unzip \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

RUN curl --fail --silent --show-error --location \
        https://getcomposer.org/download/2.11.4/composer.phar \
        --output /usr/local/bin/composer \
    && echo '564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de  /usr/local/bin/composer' | sha256sum -c - \
    && chmod 0755 /usr/local/bin/composer

WORKDIR /app

RUN mkdir -p bootstrap/cache storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/testing storage/framework/views storage/logs
