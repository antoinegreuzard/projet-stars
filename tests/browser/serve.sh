#!/bin/sh
# Serves the seeded site for the browser tests. Its database, files and emails stay apart from those of development.
# Usage: serve.sh <port> <demo: true or false>
set -e
cd "$(dirname "$0")/../.."

export LARAVEL_STORAGE_PATH="$PWD/storage/framework/testing/browser-$1"
rm -rf "$LARAVEL_STORAGE_PATH"
mkdir -p "$LARAVEL_STORAGE_PATH/logs" "$LARAVEL_STORAGE_PATH/app/public"
for directory in cache/data sessions views; do
    mkdir -p "$LARAVEL_STORAGE_PATH/framework/$directory"
done
# The page of the API documentation reads it from the storage.
cp -R storage/api-docs "$LARAVEL_STORAGE_PATH/"

export APP_ENV=local APP_DEBUG=false APP_URL="http://127.0.0.1:$1" DEMO_MODE="$2"
export DB_CONNECTION=sqlite DB_DATABASE="$LARAVEL_STORAGE_PATH/database.sqlite"
export SESSION_DRIVER=database CACHE_STORE=database QUEUE_CONNECTION=sync INERTIA_SSR_ENABLED=false
export MAIL_MAILER=log LOG_CHANNEL=single
export STAR_MUTATIONS_PER_MINUTE_PER_USER=1000 STAR_MUTATIONS_PER_MINUTE_PER_IP=1000
export PHP_CLI_SERVER_WORKERS=4
APP_KEY="$(php artisan key:generate --show --no-ansi)"
export APP_KEY

touch "$DB_DATABASE"
php artisan migrate:fresh --seed --force
cd public
# What "artisan serve" runs, without a parent process that would leave it behind.
# Laravel reads LARAVEL_STORAGE_PATH in $_ENV, which the usual php.ini leaves empty.
exec php -d variables_order=EGPCS -q -S "127.0.0.1:$1" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
