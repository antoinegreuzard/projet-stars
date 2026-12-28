#!/bin/sh
set -e

# A pull request preview inherits the settings of the demo, but has its own address.
if [ "$IS_PULL_REQUEST" = "true" ]; then
    APP_URL=
fi

# Render gives the public address of the service at run time.
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost:8080}}"

if [ "$DEMO_MODE" = "true" ]; then
    # The demo keeps nothing: each start gets a new key and the original content.
    export APP_KEY="${APP_KEY:-$(php artisan key:generate --show)}"
    touch database/database.sqlite
    php artisan migrate:fresh --seed --force
else
    php artisan migrate --force
fi

php artisan optimize

# Draws the pages for search engines and link previews. Without it, the browser draws them: a stop is not fatal.
(while :; do node bootstrap/ssr/ssr.js || true; sleep 5; done) &

# Publishes the profiles whose date has come. Not "schedule:work", which stays in memory between two runs.
(while :; do php artisan schedule:run >/dev/null || true; sleep 60; done) &

exec "$@"
