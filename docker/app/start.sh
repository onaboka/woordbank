#!/bin/sh
# Prepares the app and starts it. Safe to run on every start.
set -e
cd /app

if [ ! -f .env ]; then
    echo "No .env file. Run: cp .env.example .env" >&2
    exit 1
fi

if ! cmp -s composer.lock vendor/.installed.lock; then
    composer install --no-interaction --prefer-dist
    cp composer.lock vendor/.installed.lock
fi

grep -q '^APP_KEY=.\+' .env || php artisan key:generate --force --no-interaction

php artisan migrate --force --no-interaction

exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
