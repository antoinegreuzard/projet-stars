# syntax=docker/dockerfile:1

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --no-scripts --classmap-authoritative

FROM node:24.24.0-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
COPY --from=vendor /app/vendor/tightenco/ziggy vendor/tightenco/ziggy
RUN npm run build

FROM dunglas/frankenphp:1-php8.5-alpine
RUN apk add --no-cache nodejs && install-php-extensions gd
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
WORKDIR /app

COPY --from=vendor /app .
COPY --from=assets /app/public/build public/build
COPY --from=assets /app/bootstrap/ssr bootstrap/ssr
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

RUN php artisan package:discover \
    && adduser -D -u 1000 app \
    && chown -R app:app storage bootstrap/cache database /config/caddy /data/caddy \
    && setcap -r /usr/local/bin/frankenphp
USER app

EXPOSE 8080
HEALTHCHECK --start-period=30s CMD curl -fsS "http://localhost:${PORT:-8080}/up" -o /dev/null
ENTRYPOINT ["entrypoint"]
CMD ["sh", "-c", "exec frankenphp php-server --root public/ --listen :${PORT:-8080}"]
