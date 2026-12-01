#!/bin/sh
set -eu
: "${APP_KEY:?Configura APP_KEY en Render antes de iniciar}"
: "${FIREBASE_DATABASE_URL:?Configura FIREBASE_DATABASE_URL en Render}"
: "${FIREBASE_CREDENTIALS:=/etc/secrets/firebase-credentials.json}"
export FIREBASE_CREDENTIALS
if [ ! -r "$FIREBASE_CREDENTIALS" ]; then
    echo "Falta el archivo secreto de Firebase configurado en Render." >&2
    exit 1
fi
install -o root -g www-data -m 640 "$FIREBASE_CREDENTIALS" /tmp/petcare-firebase.json
export FIREBASE_CREDENTIALS=/tmp/petcare-firebase.json
PORT="${PORT:-10000}"
case "$PORT" in *[!0-9]*|'') echo 'PORT debe ser numerico' >&2; exit 1;; esac
sed -i "s/^Listen 80$/Listen $PORT/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:10000>/<VirtualHost *:$PORT>/" /etc/apache2/sites-available/000-default.conf
php artisan config:cache
exec apache2-foreground
