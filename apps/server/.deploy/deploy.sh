#!/usr/bin/env bash
set -e

# ==========================================================================
# MCS Network — Backend Production Deployment Script (Monorepo)
# Target: CloudPanel VPS (/home/network-admin/htdocs/admin.mcsnetwork.co.uk)
# User: network-admin (non-root to preserve permissions)
# Triggered by: Monorepo GitHub Actions CI/CD pipeline
# ==========================================================================

TARGET_DIR="${TARGET_DIR:-/home/network-admin/htdocs/admin.mcsnetwork.co.uk}"
BRANCH="${DEPLOY_BRANCH:-main}"

echo "========================================================"
echo "Starting Deployment for MCS Network Backend"
echo "Target: $TARGET_DIR (Branch: $BRANCH, Synced: ${DEPLOY_SYNCED:-false})"
echo "========================================================"

cd "$TARGET_DIR"

# 1. CloudPanel PHP Binary Resolution (prefer highest available)
if [ -x "/usr/bin/php8.4" ]; then
    PHP_BIN="/usr/bin/php8.4"
elif [ -x "/usr/bin/php8.3" ]; then
    PHP_BIN="/usr/bin/php8.3"
elif [ -x "/usr/bin/php8.2" ]; then
    PHP_BIN="/usr/bin/php8.2"
else
    PHP_BIN=$(which php)
fi

echo "Using PHP Binary: $($PHP_BIN -v | head -n 1)"

# 2. Code Sync (skip git fetch when files were already synced from monorepo CI via rsync)
if [ "${DEPLOY_SYNCED:-false}" != "true" ] && [ -d .git ]; then
    if [ -f .env ]; then
        cp .env .env.deploy.bak
    fi

    echo "Fetching latest changes from git..."
    git config --global --get-all safe.directory 2>/dev/null | grep -qxF "$TARGET_DIR" || git config --global --add safe.directory "$TARGET_DIR"
    git fetch origin "$BRANCH"
    git checkout -B "$BRANCH" "origin/$BRANCH"
    git reset --hard "origin/$BRANCH"

    git rm --cached .env 2>/dev/null || true
    if [ -f .env.deploy.bak ]; then
        cp .env.deploy.bak .env
        rm -f .env.deploy.bak
    fi
else
    echo "Using monorepo release synced by CI/CD (preserving .env and storage/)..."
fi

# Ensure writable Laravel runtime directories exist
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Clear bootstrap config cache to use real production .env
$PHP_BIN artisan config:clear || true

# 3. Production Dependencies
echo "Installing composer production dependencies..."
COMPOSER_BIN="/usr/local/bin/composer"
if [ ! -x "$COMPOSER_BIN" ]; then
    COMPOSER_BIN=$(which composer)
fi

$PHP_BIN "$COMPOSER_BIN" install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# 4. Safe Database Migrations
echo "Running database migrations..."
$PHP_BIN artisan migrate --force

# 5. Storage Symlink
echo "Verifying storage link..."
$PHP_BIN artisan storage:link || true

# 6. Ensure Laravel Scheduler Cron & Signal Queue Workers to Reload
echo "Verifying scheduler cron entry..."
if command -v crontab >/dev/null 2>&1; then
    CURRENT_CRON=$(crontab -l 2>/dev/null || true)
    if ! printf '%s\n' "$CURRENT_CRON" | grep -qF "artisan schedule:run"; then
        CRON_LINE="* * * * * cd \"$TARGET_DIR\" && \"$PHP_BIN\" artisan schedule:run >> /dev/null 2>&1"
        if [ -n "$CURRENT_CRON" ]; then
            (printf '%s\n%s\n' "$CURRENT_CRON" "$CRON_LINE") | crontab - || true
        else
            printf '%s\n' "$CRON_LINE" | crontab - || true
        fi
        echo "Added Laravel scheduler cron job."
    fi
fi

echo "Restarting queue workers..."
$PHP_BIN artisan queue:restart || true

# 7. Atomic Production Cache Rebuild
echo "Rebuilding production caches..."
$PHP_BIN artisan optimize:clear
$PHP_BIN artisan optimize

# 8. Reload OPcache
$PHP_BIN -r "function_exists('opcache_reset') && opcache_reset();" || true

# 9. Revalidate Next.js ISR Caches
echo "Purging frontend ISR caches..."
$PHP_BIN -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); App\Services\FrontendRevalidationService::revalidateAll();' || true

echo "========================================================"
echo "Backend deployment completed successfully!"
echo "========================================================"
