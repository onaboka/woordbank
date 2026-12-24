#!/bin/sh
# Installs packages when the lock file changed, then starts Vite with hot reload.
set -e
cd /app

if ! cmp -s package-lock.json node_modules/.installed.lock; then
    npm ci --no-audit --no-fund
    cp package-lock.json node_modules/.installed.lock
fi

exec npm run dev
