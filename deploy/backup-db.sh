#!/usr/bin/env bash
# Sauvegarde quotidienne de la base, lancée par le cron du compte deploy :
#   30 2 * * * bash /opt/qualimoji/current/deploy/backup-db.sh >> ~/backups/qualimoji/backup.log 2>&1
#
# Restaurer (remplace les données actuelles, faire d'abord une sauvegarde) :
#   gunzip -c FICHIER.sql.gz | mysql -u UTILISATEUR -p BASE
set -euo pipefail
umask 077

APP="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)"
DEST="${BACKUP_DIR:-$HOME/backups/qualimoji}"
KEEP_DAYS="${KEEP_DAYS:-30}"

mkdir -p "$DEST"
chmod 700 "$DEST"
WORK="$(mktemp -d "$DEST/.tmp.XXXXXX")"
trap 'rm -rf "$WORK"' EXIT
trap 'echo "$(date "+%F %T") ECHEC de la sauvegarde" >&2' ERR

# Le mot de passe passe par un fichier privé : il n'apparaît ni dans `ps` ni dans le journal.
DB="$(cd "$APP" && php -r '
    require "vendor/autoload.php";
    $env = Dotenv\Dotenv::parse(file_get_contents(".env"));
    $quote = fn ($v) => "\"".addcslashes($v, "\\\"")."\"";
    file_put_contents($argv[1], "[client]\nhost=".$quote($env["DB_HOST"])."\nport=".$env["DB_PORT"]
        ."\nuser=".$quote($env["DB_USERNAME"])."\npassword=".$quote($env["DB_PASSWORD"])."\n");
    echo $env["DB_DATABASE"];
' "$WORK/my.cnf")"

mysqldump --defaults-extra-file="$WORK/my.cnf" --single-transaction --quick --no-tablespaces "$DB" > "$WORK/dump.sql"

# Une sauvegarde coupée en route ne doit pas passer pour bonne.
tail -n 1 "$WORK/dump.sql" | grep -q '^-- Dump completed'
gzip -9 "$WORK/dump.sql"
gzip -t "$WORK/dump.sql.gz"

FILE="$DEST/$DB-$(date +%Y%m%d-%H%M%S).sql.gz"
mv "$WORK/dump.sql.gz" "$FILE"

# Atteint seulement après une sauvegarde réussie : un échec répété n'efface jamais les anciennes.
find "$DEST" -maxdepth 1 -type f -name "$DB-*.sql.gz" -mtime "+$KEEP_DAYS" -delete

echo "$(date "+%F %T") OK $(basename "$FILE") ($(du -h "$FILE" | cut -f1))"
