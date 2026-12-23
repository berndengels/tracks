#!/usr/bin/env bash
set -e

APP_DIR="/var/www/vhosts/segel-helden.de/tracks.segel-helden.de"
PHP_BIN="/opt/plesk/php/8.4/bin/php"
COMPOSER_BIN="/usr/bin/composer"

# Plesk-Systemuser automatisch vom Projektordner auslesen
SYS_USER=$(stat -c '%U' "$APP_DIR")

run_as_user() {
    if [ "$(id -un)" = "$SYS_USER" ]; then
        bash -c "$1"
    else
        su -s /bin/bash "$SYS_USER" -c "$1"
    fi
}

echo "Starte Deployment für $APP_DIR als User $SYS_USER..."

# Falls zuvor als root gearbeitet wurde: Besitzer vorab korrigieren
if [ "$(id -u)" -eq 0 ]; then
    chown -R "$SYS_USER":psacln "$APP_DIR"
fi

run_as_user "
    cd '$APP_DIR'

    # Wartungsmodus aktivieren (falls App bereits initialisiert ist)
    $PHP_BIN artisan down --retry=60 || true

    # Code aktualisieren
    git pull origin main

    # PHP-Abhängigkeiten installieren
    $PHP_BIN $COMPOSER_BIN install --no-dev --no-interaction --prefer-dist --optimize-autoloader

    # Falls .env fehlt, aus .env.example kopieren
    if [ ! -f .env ] && [ -f .env.example ]; then
        cp .env.example .env
    fi

    # APP_KEY nur generieren, wenn noch keiner gesetzt ist
    if grep -q '^APP_KEY=$' .env; then
        $PHP_BIN artisan key:generate --force
    fi

    # Frontend-Assets bauen (falls package.json vorhanden)
    if [ -f package.json ]; then
        npm ci --no-audit
        npm run build
    fi

    # Datenbank-Migrationen & Laravel-Caches aktualisieren
    $PHP_BIN artisan migrate --force
    $PHP_BIN artisan optimize:clear
    $PHP_BIN artisan config:cache
    $PHP_BIN artisan route:cache
    $PHP_BIN artisan view:cache

    # Wartungsmodus beenden
    $PHP_BIN artisan up
"

echo "Deployment erfolgreich abgeschlossen."
