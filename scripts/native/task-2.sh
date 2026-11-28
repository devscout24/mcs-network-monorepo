#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/../.."
cd apps/server
composer install --no-interaction
php -r "file_exists('.env') || copy('.env.example', '.env');"
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan key:generate --ansi
php artisan migrate --seed --force --no-interaction
