#!/usr/bin/env bash
set -e
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
source "$SCRIPT_DIR/php-env.sh"
MONOREPO_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
cd "$MONOREPO_ROOT"

if ! command -v php >/dev/null 2>&1; then
  echo "⚠️  [server] PHP is not installed on this machine yet — skipping local Laravel server."
  exit 0
fi

if [ ! -f "apps/server/vendor/autoload.php" ]; then
  echo "📦 [server] apps/server/vendor not found — running initial server setup..."
  bash "$SCRIPT_DIR/task-2.sh"
fi

cd "$MONOREPO_ROOT/apps/server"
[ -f .env ] || cp .env.example .env

if ! grep -q '^APP_KEY=base64:' .env 2>/dev/null; then
  php artisan key:generate --ansi
fi

php artisan storage:link --quiet 2>/dev/null || true

DB_CONN="$(grep -E '^DB_CONNECTION=' .env | cut -d= -f2 | tr -d ' "\r' || echo mysql)"

if [ "$DB_CONN" = "mysql" ]; then
  # Auto-start global-msql container if Docker is available and container is not running yet
  if command -v docker >/dev/null 2>&1 && [ -f "$MONOREPO_ROOT/global-msql.yml" ]; then
    if ! docker ps --format '{{.Names}}' 2>/dev/null | grep -qx 'global-msql'; then
      echo "🐳 [server] Starting global-msql MySQL container..."
      docker compose -f "$MONOREPO_ROOT/global-msql.yml" up -d --wait
    fi
  fi

  # Ensure target MySQL database exists and check if initial migration+seed is needed
  NEEDS_SEED="$(php -r '
    require "vendor/autoload.php";
    $env = Dotenv\Dotenv::createImmutable(__DIR__)->safeLoad();
    $host = $env["DB_HOST"] ?? "127.0.0.1";
    $port = $env["DB_PORT"] ?? "3306";
    $db   = $env["DB_DATABASE"] ?? "mcs_network";
    $user = $env["DB_USERNAME"] ?? "root";
    $pass = $env["DB_PASSWORD"] ?? "root";
    try {
      $pdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
      $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
      $pdo->exec("USE `{$db}`");
      $stmt = $pdo->query("SHOW TABLES LIKE \"users\"");
      echo ($stmt && $stmt->rowCount() > 0) ? "0" : "1";
    } catch (Throwable $e) {
      fwrite(STDERR, "⚠️  [server] MySQL connection warning: " . $e->getMessage() . "\n");
      echo "err";
    }
  ')"

  if [ "$NEEDS_SEED" = "1" ]; then
    echo "🗄️  [server] Migrating and seeding MySQL database in global-msql..."
    php artisan migrate --seed --force --no-interaction
  fi
elif [ "$DB_CONN" = "sqlite" ]; then
  if php -m | grep -iq '^pdo_sqlite$'; then
    touch database/database.sqlite
    if [ ! -s database/database.sqlite ]; then
      echo "🗄️  [server] Initializing and seeding SQLite database..."
      php artisan migrate --seed --force --no-interaction
    fi
  else
    echo "⚠️  [server] Missing php-sqlite. Starting in stateless mode..."
    cd public
    exec env SESSION_DRIVER=file CACHE_STORE=file php -d variables_order=EGPCS -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
  fi
fi

echo "🚀 [server] Laravel API & Super Admin running on http://127.0.0.1:8000 (DB: $DB_CONN)"
cd public
exec php -d variables_order=EGPCS -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
