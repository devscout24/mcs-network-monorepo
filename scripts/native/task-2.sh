#!/usr/bin/env bash
set -e
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
source "$SCRIPT_DIR/php-env.sh"
MONOREPO_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
cd "$MONOREPO_ROOT"

if ! command -v php >/dev/null 2>&1 || ! command -v composer >/dev/null 2>&1; then
  echo "❌ PHP and/or Composer are not installed yet."
  exit 1
fi

cd "$MONOREPO_ROOT/apps/server"
composer install --no-interaction
php -r "file_exists('.env') || copy('.env.example', '.env');"

if ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
  php artisan key:generate --ansi
fi

DB_CONN="$(grep -E '^DB_CONNECTION=' .env | cut -d= -f2 | tr -d ' "\r' || echo mysql)"
if [ "$DB_CONN" = "mysql" ]; then
  if command -v docker >/dev/null 2>&1 && [ -f "$MONOREPO_ROOT/global-msql.yml" ]; then
    if ! docker ps --format '{{.Names}}' 2>/dev/null | grep -qx 'global-msql'; then
      echo "🐳 Starting global-msql MySQL container..."
      docker compose -f "$MONOREPO_ROOT/global-msql.yml" up -d --wait
    fi
  fi
  php -r '
    require "vendor/autoload.php";
    $env = Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();
    $host = $env["DB_HOST"] ?? "127.0.0.1";
    $port = $env["DB_PORT"] ?? "3306";
    $db   = $env["DB_DATABASE"] ?? "mcs_network";
    $user = $env["DB_USERNAME"] ?? "root";
    $pass = $env["DB_PASSWORD"] ?? "root";
    $pdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
  '
elif [ "$DB_CONN" = "sqlite" ]; then
  php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
fi

php artisan migrate --seed --force --no-interaction
