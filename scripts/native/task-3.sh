#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/../.."
cd apps/server && composer validate && php bin/check.php
