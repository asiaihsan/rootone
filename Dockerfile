# PHP 8.3 (SQLite support is already included)
FROM php:8.3-cli-alpine

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction

# /data holds everything that must survive a restart (see docker-compose.yml)
ENV APP_NAME=Rootone \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/database.sqlite \
    CACHE_STORE=file \
    LOG_CHANNEL=stderr

# Run as a normal user instead of root
RUN mkdir -p /data && chown -R www-data:www-data /data storage bootstrap/cache
USER www-data

EXPOSE 8000
CMD ["sh", "docker/start.sh"]
