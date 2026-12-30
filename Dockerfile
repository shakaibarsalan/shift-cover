# The PHP that everything runs on, the tests too.
FROM php:8.4-cli-alpine AS php
RUN docker-php-ext-install pdo_mysql pcntl
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_HOME=/tmp/composer
WORKDIR /app

FROM node:24-slim AS page
WORKDIR /page
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.ts tsconfig.json ./
COPY resources resources
RUN npm run build

FROM php
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-progress
COPY . .
COPY --from=page /page/public/build public/build
RUN composer dump-autoload --no-dev --optimize && chown -R www-data storage bootstrap/cache
USER www-data
EXPOSE 8000
# PHP's own small server is enough to try it out. In real use FPM or FrankenPHP belongs here.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--no-reload"]
