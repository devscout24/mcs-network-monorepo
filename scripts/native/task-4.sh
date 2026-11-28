#!/usr/bin/env bash
set -e
export PATH="$HOME/.config/herd-lite/bin:$HOME/.local/bin:/usr/local/bin:$PATH"
cd "$(dirname "$0")/../.."
cd apps/server && php artisan test --colors=never
