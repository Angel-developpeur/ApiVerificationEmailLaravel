#!/bin/sh
set -e

# Copy .env file if it doesn't exist
if [ ! -f .env ]; then
    echo "Creating .env file from .env.example..."
    cp .env.example .env
    php artisan key:generate --force
fi

# Ensure SQLite database exists
if [ ! -f database/database.sqlite ]; then
    echo "Creating database/database.sqlite..."
    touch database/database.sqlite
fi

# Install dependencies if vendor directory is missing
if [ ! -d vendor ]; then
    echo "Installing Composer dependencies..."
    composer install --no-interaction --optimize-autoloader
fi

# Run migrations
echo "Running migrations..."
php artisan migrate --force

# Adjust permissions for storage and database
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache /var/www/database

# Execute the container's main command (from CMD)
exec "$@"
