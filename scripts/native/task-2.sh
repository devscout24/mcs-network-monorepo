#!/usr/bin/env bash
set -e
export PATH="$HOME/.config/herd-lite/bin:$HOME/.local/bin:/usr/local/bin:$PATH"
cd "$(dirname "$0")/../.."

if ! command -v php >/dev/null 2>&1 || ! command -v composer >/dev/null 2>&1; then
  echo "❌ PHP and/or Composer are not installed yet."
  echo "   Install them first, then run: bun run setup:server"
  exit 1
fi

cd apps/server
composer install --no-interaction
php -r "file_exists('.env') || copy('.env.example', '.env');"
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan key:generate --ansi
php artisan migrate --seed --force --no-interaction
