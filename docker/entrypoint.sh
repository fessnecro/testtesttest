#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

if [ -z "${APP_KEY:-}" ] && ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
    php artisan key:generate --force || true
fi

# Wait for Postgres
if [ -n "${DB_HOST:-}" ]; then
    until php -r "exit(@fsockopen(getenv('DB_HOST'), (int)(getenv('DB_PORT') ?: 5432)) ? 0 : 1);"; do
        echo "Waiting for Postgres at ${DB_HOST}:${DB_PORT:-5432}..."
        sleep 1
    done
fi

# Wait for RabbitMQ
if [ -n "${RABBITMQ_HOST:-}" ]; then
    until php -r "exit(@fsockopen(getenv('RABBITMQ_HOST'), (int)(getenv('RABBITMQ_PORT') ?: 5672)) ? 0 : 1);"; do
        echo "Waiting for RabbitMQ at ${RABBITMQ_HOST}:${RABBITMQ_PORT:-5672}..."
        sleep 1
    done
fi

# Wait for Redis
if [ -n "${REDIS_HOST:-}" ]; then
    until php -r "exit(@fsockopen(getenv('REDIS_HOST'), (int)(getenv('REDIS_PORT') ?: 6379)) ? 0 : 1);"; do
        echo "Waiting for Redis at ${REDIS_HOST}:${REDIS_PORT:-6379}..."
        sleep 1
    done
fi

# Only the API role runs migrations to avoid races.
if [ "${CONTAINER_ROLE:-app}" = "app" ]; then
    php artisan migrate --force
    php artisan config:clear || true
fi

exec "$@"
