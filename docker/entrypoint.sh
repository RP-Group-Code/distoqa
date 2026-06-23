#!/bin/sh

# Exit immediately if a command exits with a non-zero status
set -e

# Clear host-cached configuration and bootstrap files if they exist
echo "Clearing host-cached bootstrap files..."
rm -f bootstrap/cache/config.php
rm -f bootstrap/cache/routes-v7.php
rm -f bootstrap/cache/packages.php
rm -f bootstrap/cache/services.php

# Run standard Laravel initialization steps
echo "Caching configuration..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Wait for DB to be ready before running migrations
echo "Waiting for database connection..."
until php artisan db:show > /dev/null 2>&1; do
  echo "Database is unavailable - sleeping..."
  sleep 2
done

echo "Running migrations..."
php artisan migrate --force

# Pass control to CMD (which is php-fpm by default)
exec "$@"
