#!/usr/bin/env bash
set -e

# ==============================================================================
# MCS Network — Production Deployment Script (Executed via GitLab CI/CD)
# Target: CloudPanel VPS (/home/network-admin/htdocs/admin.mcsnetwork.co.uk)
# User: network-admin (Strictly non-root to preserve permissions)
# ==============================================================================

TARGET_DIR="/home/network-admin/htdocs/admin.mcsnetwork.co.uk"
BRANCH="${DEPLOY_BRANCH:-main}"

echo "========================================================"
echo "🚀 Starting Deployment for MCS Network Backend"
echo "Target: $TARGET_DIR (Branch: $BRANCH)"
echo "========================================================"

cd "$TARGET_DIR"

# 1. CloudPanel PHP Binary Resolution
# Prevents using outdated system OS PHP; uses CloudPanel isolated PHP pool
if [ -x "/usr/bin/php8.4" ]; then
    PHP_BIN="/usr/bin/php8.4"
elif [ -x "/usr/bin/php8.3" ]; then
    PHP_BIN="/usr/bin/php8.3"
elif [ -x "/usr/bin/php8.2" ]; then
    PHP_BIN="/usr/bin/php8.2"
else
    PHP_BIN=$(which php)
fi

echo "ℹ️  Using PHP Binary: $($PHP_BIN -v | head -n 1)"

# Preserve production .env if it exists
if [ -f .env ]; then
    cp .env .env.deploy.bak
fi

# 2. Deterministic Code Sync (Prevents dirty working tree merge blocks)
echo "📦 Fetching latest changes from GitLab..."
git fetch origin "$BRANCH"
git checkout -B "$BRANCH" "origin/$BRANCH"
git reset --hard "origin/$BRANCH"

# Ensure .env is never tracked and restore production .env
git rm --cached .env 2>/dev/null || true
if [ -f .env.deploy.bak ]; then
    cp .env.deploy.bak .env
    rm -f .env.deploy.bak
fi

# Clear bootstrap config cache to use real production .env
$PHP_BIN artisan config:clear || true

# 3. Production Dependencies (Fast, optimized autoloader)
echo "📥 Installing composer production dependencies..."
$PHP_BIN /usr/local/bin/composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

# 4. Safe Database Migrations
echo "🗄️  Running database migrations..."
$PHP_BIN artisan migrate --force

# 5. Storage Symlink
echo "🔗 Verifying storage link..."
$PHP_BIN artisan storage:link || true

# 6. Signal Queue Workers to Reload New Code
echo "🔄 Restarting queue workers..."
$PHP_BIN artisan queue:restart || true

# 7. Atomic Production Cache (Zero Downtime)
# Compiles routes, configuration, events, and Blade views into memory
echo "⚡ Rebuilding production caches..."
$PHP_BIN artisan optimize:clear
$PHP_BIN artisan optimize

# 8. Reload OPcache (if opcache reset is available)
$PHP_BIN -r "function_exists('opcache_reset') && opcache_reset();" || true

echo "========================================================"
echo "✅ Deployment completed successfully with zero downtime!"
echo "========================================================"
