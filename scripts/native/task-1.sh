#!/usr/bin/env bash
set -e
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
source "$SCRIPT_DIR/php-env.sh"
cd "$SCRIPT_DIR/../.."

if ! command -v php >/dev/null 2>&1; then
  echo "⚠️  [server] PHP is not installed on this machine yet — skipping local Laravel server."
  exit 0
fi

if [ ! -f "apps/server/vendor/autoload.php" ]; then
  echo "📦 [server] apps/server/vendor not found — running initial server setup..."
  bash "$SCRIPT_DIR/task-2.sh"
fi

cd apps/server
[ -f .env ] || cp .env.example .env

if ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
  php artisan key:generate --ansi
fi

DB_CONN="$(grep -E '^DB_CONNECTION=' .env | cut -d= -f2 | tr -d ' "\r' || echo sqlite)"
if [ "$DB_CONN" = "sqlite" ]; then
  if php -m | grep -iq '^pdo_sqlite$'; then
    touch database/database.sqlite
    if [ ! -s database/database.sqlite ]; then
      echo "🗄️  [server] Initializing and seeding SQLite database..."
      php artisan migrate --seed --force --no-interaction
    fi
  else
    echo "⚠️  [server] PHP SQLite driver (php-sqlite) is not installed yet."
    echo "   Run 'sudo pacman -S php-sqlite php-gd' and restart 'bun run dev' to enable full database & admin login."
    exec env SESSION_DRIVER=file CACHE_STORE=file php artisan serve --host=127.0.0.1 --port=8000
  fi
fi

exec php artisan serve --host=127.0.0.1 --port=8000
