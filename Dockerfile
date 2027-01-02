# -------------------------
# Stage 1 — Build (Composer)
# -------------------------
FROM php:8.3.36-fpm AS builder

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libpq-dev \
    libzip-dev

# PHP extensions
RUN docker-php-ext-install pdo pdo_pgsql zip

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Workdir
WORKDIR /var/www/html

# Copy app files
COPY . .

# Install dependencies optimized for production
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

# -------------------------
# Stage 2 — Production image
# -------------------------
FROM php:8.3.36-fpm

RUN printf '%s\n' 'session.upload_progress.enabled = Off' > /usr/local/etc/php/conf.d/99-security.ini

# Install only what is needed at runtime
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libzip-dev \
    unzip \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo pdo_pgsql zip

WORKDIR /var/www/html

# Copy built app
COPY --from=builder /var/www/html /var/www/html

# Permissions for storage/bootstrap
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 8000

CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]

##  CMD ["sh", "-c", "php artisan up && exec php artisan serve --host=0.0.0.0 --port=8000"]

##  CMD ["sh", "-c", "php artisan down --render=errors::503 && exec php artisan serve --host=0.0.0.0 --port=8000"]

## CMD ["sh", "-c", "php artisan migrate --force && php artisan serve --host=0.0.0.0 --port=8000"]

##  CMD ["sh", "-c", "php artisan migrate --force && php artisan economy:publish && php artisan serve --host=0.0.0.0 --port=8000"]

##  CMD ["sh", "-c", "php artisan migrate:fresh --seed --force && php artisan storage:link && php artisan serve --host=0.0.0.0 --port=8000"]