#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/../.."
cd apps/server && php artisan test --colors=never
