#!/usr/bin/env bash
export PATH="$HOME/.config/herd-lite/bin:$HOME/.local/bin:/usr/local/bin:$PATH"

if command -v php >/dev/null 2>&1 && [ -d "/usr/lib/php/modules" ]; then
  MONOREPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
  CONF_DIR="$MONOREPO_ROOT/apps/server/storage/framework/php-conf.d"
  mkdir -p "$CONF_DIR"
  INI_FILE="$CONF_DIR/99-monorepo-extensions.ini"
  LOADED_MODULES="$(php -m 2>/dev/null || true)"
  : > "$INI_FILE"

  for ext in iconv bcmath intl exif pdo_mysql mysqli pdo_sqlite sqlite3 gd; do
    if [ -f "/usr/lib/php/modules/${ext}.so" ] && ! printf '%s\n' "$LOADED_MODULES" | grep -iqx "$ext"; then
      echo "extension=${ext}" >> "$INI_FILE"
    fi
  done

  export PHP_INI_SCAN_DIR=":${CONF_DIR}"
fi
