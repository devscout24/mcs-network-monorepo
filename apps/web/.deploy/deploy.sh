#!/usr/bin/env bash
set -e

# ==========================================================================
# MCS Network — Frontend Production Deployment Script (Monorepo)
# Target: CloudPanel VPS (/home/mcsnetwork/htdocs/mcsnetwork.co.uk)
# Process Manager: PM2 (mcs-network-frontend on port 3000)
# Triggered by: Monorepo GitHub Actions CI/CD pipeline
# ==========================================================================

# 1. Environment and Configuration
BRANCH="${DEPLOY_BRANCH:-main}"
PM2_NAME="${PM2_PROCESS:-mcs-network-frontend}"
TARGET_DIR="${TARGET_DIR:-/home/mcsnetwork/htdocs/mcsnetwork.co.uk}"
WEB_DIR="$TARGET_DIR/apps/web"
export PM2_HOME="${PM2_HOME:-/home/mcsnetwork/.pm2}"

# Set permissive umask so both mcsnetwork-frontend and mcsnetwork can access files
umask 002

# Load user profile & NVM so bun/node/pm2 are on PATH in non-interactive SSH shells
export PATH="$HOME/.bun/bin:$HOME/.npm-global/bin:$HOME/.local/bin:/usr/local/bin:$PATH"
export NVM_DIR="${NVM_DIR:-$HOME/.nvm}"
if [ -s "$NVM_DIR/nvm.sh" ]; then
    # shellcheck disable=SC1091
    source "$NVM_DIR/nvm.sh" 2>/dev/null || true
fi
for nvm_bin in "$HOME"/.nvm/versions/node/*/bin /usr/local/nvm/versions/node/*/bin; do
    [ -d "$nvm_bin" ] && export PATH="$nvm_bin:$PATH"
done
[ -f "$HOME/.profile" ] && source "$HOME/.profile" 2>/dev/null || true
[ -f "$HOME/.bashrc" ] && source "$HOME/.bashrc" 2>/dev/null || true

if [ ! -d "$TARGET_DIR" ]; then
    echo "ERROR: Site directory not found: $TARGET_DIR"
    exit 1
fi

echo "========================================================"
echo "Starting Deployment for MCS Network Frontend (Monorepo)"
echo "Target: $TARGET_DIR (Web App: $WEB_DIR, Branch: $BRANCH)"
echo "PM2 Process: $PM2_NAME (PM2_HOME: $PM2_HOME)"
echo "========================================================"

cd "$TARGET_DIR"

# 2. Bun Binary Resolution
if command -v bun &> /dev/null; then
    BUN_BIN=$(which bun)
elif [ -x "$HOME/.bun/bin/bun" ]; then
    BUN_BIN="$HOME/.bun/bin/bun"
else
    echo "ERROR: Bun is not installed. Install it with: curl -fsSL https://bun.sh/install | bash"
    exit 1
fi

echo "Using Bun: $($BUN_BIN --version)"

# 3. Code Sync (skip git fetch when files were already synced from monorepo CI via rsync)
if [ "${DEPLOY_SYNCED:-false}" != "true" ] && [ -d .git ]; then
    echo "Fetching latest changes from git..."
    git fetch origin "$BRANCH"
    git reset --hard "origin/$BRANCH"
else
    echo "Using monorepo workspace synced by CI/CD..."
fi

# 4. Clean Stale Build Cache
echo "Cleaning previous Next.js build..."
rm -rf "$WEB_DIR/.next" "$TARGET_DIR/.next"

# 5. Install Workspace Dependencies
echo "Installing workspace dependencies..."
$BUN_BIN install --frozen-lockfile

# 6. Build Next.js Production Bundle
echo "Building Next.js production bundle in apps/web..."
NEXT_PUBLIC_API_URL="${NEXT_PUBLIC_API_URL}" "$BUN_BIN" run --cwd "$WEB_DIR" build

# Ensure group write permissions on .next build output
chmod -R g+rwX "$WEB_DIR/.next" 2>/dev/null || true

# 7. Restart or Upgrade PM2 Process to Monorepo Working Directory
if ! command -v pm2 &> /dev/null; then
    echo "ERROR: PM2 is not installed or not on PATH ($PATH). Install it with: npm install -g pm2"
    exit 1
fi
PM2_BIN=$(command -v pm2)
echo "Using PM2: $PM2_BIN ($($PM2_BIN --version))"

echo "Managing PM2 process: $PM2_NAME (using PM2_HOME: $PM2_HOME)..."
if "$PM2_BIN" describe "$PM2_NAME" &> /dev/null; then
    CURRENT_PM2_CWD=$("$PM2_BIN" jlist 2>/dev/null | grep -o "\"name\":\"$PM2_NAME\".*" | grep -o '"pm_cwd":"[^"]*"' | head -n 1 | cut -d'"' -f4 || true)
    if [ "$CURRENT_PM2_CWD" = "$WEB_DIR" ]; then
        echo "Restarting existing monorepo PM2 process..."
        "$PM2_BIN" restart "$PM2_NAME" --update-env
    else
        echo "Migrating PM2 process '$PM2_NAME' working directory to $WEB_DIR..."
        "$PM2_BIN" delete "$PM2_NAME" || true
        PORT=3000 NODE_ENV=production "$PM2_BIN" start "$BUN_BIN" --name "$PM2_NAME" --cwd "$WEB_DIR" -- run start
    fi
else
    echo "PM2 process '$PM2_NAME' not found. Starting fresh in $WEB_DIR..."
    PORT=3000 NODE_ENV=production "$PM2_BIN" start "$BUN_BIN" --name "$PM2_NAME" --cwd "$WEB_DIR" -- run start
fi

"$PM2_BIN" save

# 8. Purge Varnish Edge Cache
if [ -x /usr/bin/clpctlWrapper ]; then
    echo "Purging Varnish edge cache..."
    sudo /usr/bin/clpctlWrapper varnish-cache:purge --purge=all 2>/dev/null || true
fi

# 9. Automated Post-Deployment Verification (Smoke Test)
echo "--------------------------------------------------------"
echo "Running post-deployment health checks..."
echo "--------------------------------------------------------"

sleep 3

MAX_RETRIES=10
RETRY_COUNT=0
HEALTHY=false
HTTP_STATUS=""

while [ $RETRY_COUNT -lt $MAX_RETRIES ]; do
    RETRY_COUNT=$((RETRY_COUNT + 1))
    HTTP_STATUS=$(curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:3000 || true)

    if [ "$HTTP_STATUS" = "200" ]; then
        echo "✓ Next.js server is responding with HTTP 200 (attempt $RETRY_COUNT)"
        HEALTHY=true
        break
    else
        echo "Waiting for server to become ready (attempt $RETRY_COUNT, status: $HTTP_STATUS)..."
        sleep 2
    fi
done

if [ "$HEALTHY" != "true" ]; then
    echo "ERROR: Server failed health check after $MAX_RETRIES attempts (HTTP $HTTP_STATUS)."
    exit 1
fi

# Verify CSS assets referenced by the rendered homepage are accessible (prevents unstyled page bug)
echo "Verifying CSS assets referenced in homepage..."
HTML_OUTPUT=$(curl -s http://127.0.0.1:3000)
CSS_CHUNKS=$(echo "$HTML_OUTPUT" | grep -oE '/_next/static/chunks/[^"'\'' >]+\.css' | sort -u || true)

if [ -z "$CSS_CHUNKS" ]; then
    echo "WARNING: No CSS chunk links found in HTML output."
else
    for chunk in $CSS_CHUNKS; do
        CHUNK_STATUS=$(curl -s -o /dev/null -w "%{http_code}" "http://127.0.0.1:3000$chunk")
        if [ "$CHUNK_STATUS" != "200" ]; then
            echo "ERROR: CSS asset $chunk failed with HTTP $CHUNK_STATUS"
            exit 1
        fi
        echo "  ✓ $chunk ($CHUNK_STATUS)"
    done
fi

echo "========================================================"
echo "Frontend deployment and verification completed successfully!"
echo "========================================================"
