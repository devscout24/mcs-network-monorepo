#!/usr/bin/env bash
set -e
export PATH="$HOME/.config/herd-lite/bin:$HOME/.local/bin:/usr/local/bin:$PATH"
cd "$(dirname "$0")/../.."
cd apps/server && composer validate && php bin/check.php
