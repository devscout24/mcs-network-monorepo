#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/../.."
(cd apps/server && composer install --no-interaction && composer run db:setup)
