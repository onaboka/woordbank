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

# Certificate for https://woordbank.local. It is valid only for this name and cannot sign others.
certs=docker/proxy/certs
if ! openssl x509 -checkend 0 -noout -in $certs/woordbank.local.crt >/dev/null 2>&1; then
    mkdir -p $certs
    (umask 077 && openssl req -x509 -newkey rsa:2048 -nodes -sha256 -days 800 \
        -subj "/CN=woordbank.local" \
        -addext "subjectAltName=DNS:woordbank.local" \
        -addext "basicConstraints=critical,CA:FALSE" \
        -addext "extendedKeyUsage=serverAuth" \
        -keyout $certs/woordbank.local.key -out $certs/woordbank.local.crt 2>/dev/null)
    echo "New certificate for woordbank.local. Trust it once: see README.md"
fi

php artisan migrate --force --no-interaction

exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
