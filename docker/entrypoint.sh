#!/bin/sh
set -e
# Runs on every container start. Only the "app" role runs migrations and caches config.
if [ "${CONTAINER_ROLE:-app}" = "app" ]; then
    if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
        php artisan migrate --force
    fi
    php artisan storage:link >/dev/null 2>&1 || true
    php artisan optimize
fi
exec "$@"
