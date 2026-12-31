#!/usr/bin/env bash
# Usage: activate.sh <deploy_path> <release>
# Runs on the VPS from inside releases/<release>, after the archive is extracted.
set -euo pipefail

DEPLOY_PATH="$1"
RELEASE="$2"
RELEASE_PATH="$DEPLOY_PATH/releases/$RELEASE"
SHARED_PATH="$DEPLOY_PATH/shared"

[ -f "$SHARED_PATH/deploy.env" ] && source "$SHARED_PATH/deploy.env"
PHP_BIN="${PHP_BIN:-php}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"

trap 'echo "Activation failed, removing release $RELEASE" >&2; rm -rf "$RELEASE_PATH"' ERR

if [ ! -f "$SHARED_PATH/.env" ]; then
    echo "Missing $SHARED_PATH/.env" >&2
    false
fi

echo "==> Linking shared files"
mkdir -p "$SHARED_PATH"/storage/{app/public,framework/{cache/data,sessions,views},logs}
cd "$RELEASE_PATH"
rm -rf storage
ln -sfn "$SHARED_PATH/storage" storage
ln -sfn "$SHARED_PATH/.env" .env

echo "==> Preparing release"
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan storage:link --force

# PHP-FPM runs as www-data, the release belongs to deploy. Laravel rewrites
# bootstrap/cache whenever a cache file is missing: without the group write
# bit, that write fails, no service provider is registered, and every page
# answers 500 with "Target class [view] does not exist".
mkdir -p "$RELEASE_PATH/bootstrap/cache"
chmod -R ug+rwX "$RELEASE_PATH/bootstrap/cache"

"$PHP_BIN" artisan optimize

# `optimize` exits 0 even when it writes nothing readable. This release is
# about to serve production: check the caches are really there rather than
# trust the exit code.
for cache in config.php routes-v7.php events.php; do
    if [ ! -f "$RELEASE_PATH/bootstrap/cache/$cache" ]; then
        echo "Missing bootstrap/cache/$cache after optimize" >&2
        false
    fi
done

touch "$RELEASE_PATH/.ready"
trap - ERR

echo "==> Switching current -> $RELEASE"
ln -sfn "$RELEASE_PATH" "$DEPLOY_PATH/current.tmp"
mv -Tf "$DEPLOY_PATH/current.tmp" "$DEPLOY_PATH/current"

"$PHP_BIN" artisan queue:restart
if [ -n "${PHP_FPM_SERVICE:-}" ]; then
    sudo -n systemctl reload "$PHP_FPM_SERVICE"
fi

echo "==> Cleaning old releases (keeping $KEEP_RELEASES)"
cd "$DEPLOY_PATH/releases"
for old in $(ls -1 | grep -E '^[0-9]{14}$' | sort | head -n "-$KEEP_RELEASES"); do
    if [ "$old" != "$RELEASE" ]; then
        rm -rf "$old"
    fi
done

echo "==> Release $RELEASE is live"
