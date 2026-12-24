FROM php:8.4-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libpq-dev libicu-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql intl zip pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY start.sh /usr/local/bin/start-app

ENV COMPOSER_HOME=/tmp/composer \
    HOME=/tmp \
    PHP_CLI_SERVER_WORKERS=6

WORKDIR /app
CMD ["sh", "/usr/local/bin/start-app"]
