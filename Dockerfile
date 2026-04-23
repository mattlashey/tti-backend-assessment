FROM php:8.4-cli

RUN apt-get update && apt-get install -y \
        git curl zip unzip libzip-dev libpng-dev libxml2-dev \
    && docker-php-ext-install pdo_mysql zip bcmath \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Copy lock file first so this layer is only invalidated when dependencies change.
COPY composer.json composer.lock ./
RUN composer install --no-scripts --no-autoloader

# Copy the full application (scaffold + custom code).
COPY . .

# Ensure writable cache dirs exist before artisan runs in post-autoload-dump.
RUN mkdir -p bootstrap/cache storage/framework/{cache,sessions,views} storage/logs \
    && chmod -R 775 bootstrap/cache storage

# Generate optimised autoloader; this also fires post-autoload-dump (package:discover).
RUN composer dump-autoload --optimize

COPY scripts/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

EXPOSE 8000
ENTRYPOINT ["/entrypoint.sh"]
