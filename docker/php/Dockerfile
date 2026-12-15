FROM php:8.5.13-cli-bookworm AS runtime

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

FROM runtime AS tests
RUN curl --fail --silent --show-error --location https://pecl.php.net/get/pcov-1.0.12.tgz --output /tmp/pcov.tgz \
    && echo '23255c8c9335a9636ccb743f5302436a97a582a0bbde9869485be911bbc15da8  /tmp/pcov.tgz' | sha256sum -c - \
    && pecl install /tmp/pcov.tgz \
    && docker-php-ext-enable pcov \
    && echo 'pcov.enabled=0' >> /usr/local/etc/php/conf.d/docker-php-ext-pcov.ini \
    && rm -f /tmp/pcov.tgz

FROM node:24.24.0-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources/ resources/
COPY public/ public/
RUN npm run build

FROM runtime AS dependencias
COPY composer.json composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-autoloader --no-scripts --no-interaction --prefer-dist --no-progress

FROM runtime AS local
COPY --from=dependencias /app/vendor/ vendor/
COPY artisan composer.json composer.lock ./
COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY database/ database/
COPY public/ public/
COPY resources/ resources/
COPY routes/ routes/
COPY --from=assets /app/public/build/ public/build/
COPY --chmod=755 docker/php/meetfit-local /usr/local/bin/meetfit
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --no-interaction \
    && chown -R www-data:www-data storage
USER www-data
ENTRYPOINT ["/usr/local/bin/meetfit"]
CMD ["arrancar"]

FROM runtime AS development
