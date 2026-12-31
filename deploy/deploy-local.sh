#!/usr/bin/env bash
# Déploie le dernier commit depuis ce Mac, avec les mêmes étapes que .github/workflows/deploy.yml.
# Usage : deploy/deploy-local.sh            construit, envoie, active, contrôle
#         deploy/deploy-local.sh --build    construit seulement et affiche le dossier
set -euo pipefail

SSH_HOST="${SSH_HOST:-deploy@93.127.163.169}"
SSH_KEY="${SSH_KEY:-$HOME/.ssh/comilog_deploy}"
DEPLOY_PATH="${DEPLOY_PATH:-/opt/qualimoji}"
APP_URL="${APP_URL:-https://qualimoji.jobs-conseil.tech}"
SSH=(-i "$SSH_KEY" -o IdentitiesOnly=yes -o BatchMode=yes -o StrictHostKeyChecking=yes)

cd "$(git -C "$(dirname "$0")" rev-parse --show-toplevel)"
[ -z "$(git status --porcelain -- app bootstrap config database deploy public resources routes)" ] \
    || { echo "Des modifications ne sont pas enregistrées dans git : seul le dernier commit serait déployé." >&2; exit 1; }

WORK="$(mktemp -d)"
BUILD="$WORK/release"
[ "${1:-}" = "--build" ] || trap 'rm -rf "$WORK"' EXIT
mkdir "$BUILD"

echo "==> Construction de $(git rev-parse --short HEAD)"
git archive HEAD -- . ':!vendor' ':!node_modules' ':!public/build' ':!tests' ':!docs' ':!.claude' ':!.github' | tar -x -C "$BUILD"
git rev-parse HEAD > "$BUILD/REVISION"
(cd "$BUILD" && composer install --no-dev --no-interaction --prefer-dist --no-progress --optimize-autoloader --quiet) &
COMPOSER=$!
(cd "$BUILD" && npm ci --no-audit --no-fund --silent)
wait "$COMPOSER"
(cd "$BUILD" && npm run build --silent > "$WORK/build.log" 2>&1) || { tail -30 "$WORK/build.log" >&2; exit 1; }
[ -f "$BUILD/public/build/manifest.json" ]

if [ "${1:-}" = "--build" ]; then echo "$BUILD"; exit 0; fi

COPYFILE_DISABLE=1 tar -czf "$WORK/release.tar.gz" -C "$BUILD" \
    --exclude=./node_modules --exclude=./.env --exclude=./storage --exclude=./public/storage .

RELEASE="$(date -u +%Y%m%d%H%M%S)"
PREVIOUS="$(ssh "${SSH[@]}" "$SSH_HOST" "readlink '$DEPLOY_PATH/current' || true")"
echo "==> Envoi de la version $RELEASE"
ssh "${SSH[@]}" "$SSH_HOST" "mkdir '$DEPLOY_PATH/releases/$RELEASE'"
scp -q "${SSH[@]}" "$WORK/release.tar.gz" "$SSH_HOST:$DEPLOY_PATH/releases/$RELEASE.tar.gz"
ssh "${SSH[@]}" "$SSH_HOST" "set -e
    umask 027
    cd '$DEPLOY_PATH/releases/$RELEASE'
    tar -xzf '../$RELEASE.tar.gz'
    rm '../$RELEASE.tar.gz'
    # Lecture seule pour www-data, rien pour les autres ; g+s : les caches générés restent lisibles par PHP-FPM.
    chgrp -R www-data . && chmod -R g+rX,g-w,o-rwx . && find . -type d -exec chmod g+s {} +
    bash deploy/activate.sh '$DEPLOY_PATH' '$RELEASE'
    # Les caches sont générés : PHP-FPM n'a plus qu'à les lire.
    test -f bootstrap/cache/packages.php && test -f bootstrap/cache/services.php
    chmod -R g-w,o-rwx bootstrap/cache"

for _ in 1 2 3 4 5; do
    STATUS="$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "$APP_URL/up" || true)"
    echo "$APP_URL/up -> $STATUS"
    [ "$STATUS" = "200" ] && { echo "En ligne."; exit 0; }
    sleep 5
done
if [ -n "$PREVIOUS" ]; then
    echo "Contrôle échoué : retour à la version précédente." >&2
    ssh "${SSH[@]}" "$SSH_HOST" "bash '$DEPLOY_PATH/current/deploy/rollback.sh' '$DEPLOY_PATH'"
else
    echo "Contrôle échoué, et aucune version précédente à rétablir." >&2
fi
exit 1
