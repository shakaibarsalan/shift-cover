FROM php:8.4-cli-alpine AS php
RUN docker-php-ext-install pdo_mysql pcntl
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_HOME=/tmp/composer
WORKDIR /app
