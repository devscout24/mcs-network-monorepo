#!/usr/bin/env bash
set -e
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
source "$SCRIPT_DIR/php-env.sh"
cd "$SCRIPT_DIR/../.."

if ! command -v php >/dev/null 2>&1 || ! command -v composer >/dev/null 2>&1; then
  echo "❌ PHP and/or Composer are not installed yet."
  exit 1
fi

cd apps/server
composer install --no-interaction
php -r "file_exists('.env') || copy('.env.example', '.env');"
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"

if ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
  php artisan key:generate --ansi
fi

DB_CONN="$(grep -E '^DB_CONNECTION=' .env | cut -d= -f2 | tr -d ' "\r' || echo sqlite)"
if [ "$DB_CONN" = "sqlite" ] && ! php -m | grep -iq '^pdo_sqlite$'; then
  echo "⚠️  Composer dependencies installed & APP_KEY generated!"
  echo "   To run SQLite migrations locally on CachyOS/Arch, install php-sqlite:"
  echo "     sudo pacman -S php-sqlite php-gd"
  echo "   Then re-run: bun run setup:server"
  exit 0
fi

php artisan migrate --seed --force --no-interaction
