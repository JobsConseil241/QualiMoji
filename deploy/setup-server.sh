#!/usr/bin/env bash
# Prépare le serveur pour QualiMoji. À lancer une fois, en root ; peut être relancé sans rien écraser.
# Ne touche qu'à /opt/qualimoji, à la base « qualimoji » et au site Nginx du même nom.
set -euo pipefail

APP=qualimoji
DOMAIN=qualimoji.jobs-conseil.tech
IP=93.127.163.169
ROOT=/opt/$APP
ENV_FILE=$ROOT/shared/.env
SITE=/etc/nginx/sites-available/$APP.conf
HERE="$(cd "$(dirname "$0")" && pwd)"

[ "$(id -u)" = 0 ] || { echo "À lancer en root." >&2; exit 1; }

echo "==> Dossiers"
# Le serveur web (www-data) lit le code mais n'écrit que dans storage ; les autres comptes ne lisent rien.
for dir in $ROOT $ROOT/releases $ROOT/shared; do
    [ ! -L $dir ] || { echo "$dir est un lien symbolique : arrêt." >&2; exit 1; }
    [ -d $dir ] || install -d -o deploy -g www-data -m 2750 $dir
    chown -h deploy:www-data $dir
    chmod 2750 $dir
done
[ ! -L $ROOT/shared/storage ] || { echo "storage est un lien symbolique : arrêt." >&2; exit 1; }
if [ ! -d $ROOT/shared/storage ]; then
    install -d -o deploy -g www-data -m 2770 $ROOT/shared/storage
    setfacl -m u:www-data:rwX -m u:deploy:rwX $ROOT/shared/storage
    setfacl -d -m u:www-data:rwX -m u:deploy:rwX $ROOT/shared/storage
fi

if [ -f $ENV_FILE ]; then
    echo "==> .env déjà présent, conservé"
else
    echo "==> Base de données et .env"
    if [ -n "$(mysql -N -e "SHOW DATABASES LIKE '$APP'")" ]; then
        echo "La base « $APP » existe déjà sans .env : arrêt, à vérifier à la main." >&2; exit 1
    fi
    read -rp "Identifiant SMTP Brevo (Entrée pour le remplir plus tard) : " BREVO_LOGIN
    read -rsp "Clé SMTP Brevo (rien ne s'affiche) : " BREVO_KEY; echo
    DB_PASS="$(openssl rand -hex 16)"
    mysql <<SQL
CREATE DATABASE $APP CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '$APP'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON $APP.* TO '$APP'@'localhost';
SQL
    MAILER=log; [ -n "$BREVO_LOGIN" ] && [ -n "$BREVO_KEY" ] && MAILER=brevo
    (umask 077; cat > $ENV_FILE <<ENV
APP_NAME="QualiMoji"
APP_ENV=production
APP_KEY=base64:$(openssl rand -base64 32)
APP_DEBUG=false
APP_TIMEZONE=Africa/Libreville
APP_URL=https://$DOMAIN
APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=$APP
DB_USERNAME=$APP
DB_PASSWORD=$DB_PASS

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=local

MAIL_MAILER=$MAILER
BREVO_SMTP_LOGIN="$BREVO_LOGIN"
BREVO_SMTP_KEY="$BREVO_KEY"
MAIL_FROM_ADDRESS="no-reply@jobs-conseil.host"
MAIL_FROM_NAME="\${APP_NAME}"

WHATSAPP_API_URL=
WHATSAPP_API_TOKEN=
ENV
    )
    chown deploy:www-data $ENV_FILE; chmod 640 $ENV_FILE
fi

if [ -e $SITE ]; then
    echo "==> Site Nginx déjà présent, conservé"
else
    echo "==> Site Nginx"
    install -o root -g root -m 644 "$HERE/nginx.conf.example" $SITE
    ln -sfn $SITE /etc/nginx/sites-enabled/$APP.conf
    # Une configuration refusée ne doit pas gêner les autres sites.
    nginx -t || { rm -f /etc/nginx/sites-enabled/$APP.conf $SITE; echo "Configuration refusée, retirée." >&2; exit 1; }
    systemctl reload nginx
fi

echo "==> HTTPS"
if [ "$(getent ahostsv4 $DOMAIN | awk 'NR==1{print $1}')" = "$IP" ]; then
    certbot --nginx -d $DOMAIN --redirect --keep-until-expiring
else
    echo "Le DNS de $DOMAIN ne pointe pas encore vers $IP. Créez l'enregistrement A, attendez, puis relancez ce script."
    exit 2
fi
echo "==> Serveur prêt."
