#!/usr/bin/env bash
set -e
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
source "$SCRIPT_DIR/php-env.sh"
cd "$SCRIPT_DIR/../.."
cd apps/server && composer validate && php bin/check.php
