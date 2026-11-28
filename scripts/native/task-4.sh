#!/usr/bin/env bash
set -e
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
source "$SCRIPT_DIR/php-env.sh"
MONOREPO_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"
cd "$MONOREPO_ROOT/apps/server"

if php -m | grep -iq '^pdo_sqlite$'; then
  php artisan test --colors=never
else
  # Fallback to global-msql isolated testing database when php-sqlite is not installed locally
  php -r '
    $pdo = new PDO("mysql:host=127.0.0.1;port=3306", "root", "root", [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `mcs_network_testing` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
  '
  DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=mcs_network_testing DB_USERNAME=root DB_PASSWORD=root php artisan test --colors=never
fi
