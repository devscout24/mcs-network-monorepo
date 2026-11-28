#!/usr/bin/env bash
set -e
export PATH="$HOME/.config/herd-lite/bin:$HOME/.local/bin:/usr/local/bin:$PATH"
cd "$(dirname "$0")/../.."

if ! command -v php >/dev/null 2>&1; then
  echo "⚠️  [server] PHP is not installed on this machine yet — skipping local Laravel server."
  echo "   Frontend (apps/web) will continue running at http://localhost:3000."
  echo "   To run the backend locally too, install PHP + Composer, run 'bun run setup:server', then re-run 'bun run dev'."
  exit 0
fi

if [ ! -f "apps/server/vendor/autoload.php" ]; then
  echo "📦 [server] apps/server/vendor not found — running initial server setup..."
  bash scripts/native/task-2.sh
fi

cd apps/server && php artisan serve --host=127.0.0.1 --port=8000
