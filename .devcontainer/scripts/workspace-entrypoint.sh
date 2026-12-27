#!/bin/sh

set -eu

cd /workspaces/nadoswap

child_pid=""

cleanup() {
    if [ -n "$child_pid" ] && kill -0 "$child_pid" 2>/dev/null; then
        kill "$child_pid" 2>/dev/null || true
        wait "$child_pid" 2>/dev/null || true
    fi
    exit 0
}

trap cleanup INT TERM

while true; do
    if [ -f artisan ] && [ -f vendor/autoload.php ] && [ -f .env ]; then
        mkdir -p storage/logs storage/framework/cache storage/framework/sessions storage/framework/views storage/app/nadoswap bootstrap/cache
        php artisan serve --host=0.0.0.0 --port=8000 &
        child_pid=$!
        wait "$child_pid" || true
        child_pid=""
    fi
    sleep 2
done
