#!/bin/sh
# Runs every time the container starts.
set -e

# First start only: create the secret key Laravel uses for encryption.
[ -s /data/app.key ] || php artisan key:generate --show --no-ansi > /data/app.key
export APP_KEY="$(cat /data/app.key)"

# Create the database file if needed, then update its tables.
touch "$DB_DATABASE"
php artisan migrate --force

exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
