#!/bin/sh
# Runs every time the container starts.
set -e

# First start only: create the secret key Laravel uses for encryption.
[ -s /data/app.key ] || php artisan key:generate --show --no-ansi > /data/app.key
export APP_KEY="$(cat /data/app.key)"

# First start only: create the database and fill it with demo data.
if [ ! -f "$DB_DATABASE" ]; then
    touch "$DB_DATABASE"
    php artisan migrate --force --seed
fi

# Every start: add new tables, if there are any.
php artisan migrate --force

# The queue worker sends webhooks in the background. If it ever stops, it starts again.
(while true; do php artisan queue:work --sleep=1 --tries=3; sleep 1; done) &

exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
