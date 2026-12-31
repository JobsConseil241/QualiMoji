#!/usr/bin/env bash
# Usage: rollback.sh <deploy_path>
# Points current back to the release preceding the active one. Migrations are NOT reverted.
set -euo pipefail

DEPLOY_PATH="$1"
SHARED_PATH="$DEPLOY_PATH/shared"

[ -f "$SHARED_PATH/deploy.env" ] && source "$SHARED_PATH/deploy.env"
PHP_BIN="${PHP_BIN:-php}"

CURRENT="$(basename "$(readlink "$DEPLOY_PATH/current")")"
PREVIOUS=""
for release in $(ls -1 "$DEPLOY_PATH/releases" | grep -E '^[0-9]{14}$' | sort); do
    if [ "$release" = "$CURRENT" ]; then
        break
    fi
    if [ -f "$DEPLOY_PATH/releases/$release/.ready" ]; then
        PREVIOUS="$release"
    fi
done

if [ -z "$PREVIOUS" ]; then
    echo "No release before $CURRENT, rollback impossible" >&2
    exit 1
fi

echo "==> Rolling back $CURRENT -> $PREVIOUS"
ln -sfn "$DEPLOY_PATH/releases/$PREVIOUS" "$DEPLOY_PATH/current.tmp"
mv -Tf "$DEPLOY_PATH/current.tmp" "$DEPLOY_PATH/current"

"$PHP_BIN" "$DEPLOY_PATH/current/artisan" queue:restart
if [ -n "${PHP_FPM_SERVICE:-}" ]; then
    sudo -n systemctl reload "$PHP_FPM_SERVICE"
fi

echo "==> Rolled back to $PREVIOUS"
