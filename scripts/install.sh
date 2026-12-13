#!/usr/bin/env bash
# Première installation de l'application sur le serveur.
# Prérequis : fichier .env rempli (copie de .env.production.example).
set -euo pipefail
cd "$(dirname "$0")/.."

[ -f .env ] || { echo "Créez d'abord le fichier .env : cp .env.production.example .env && nano .env"; exit 1; }
if grep -qE "^[^#]*=.*change_me" .env; then
    echo "Le fichier .env contient encore des valeurs change_me : remplacez-les (nano .env)."; exit 1
fi

C="docker compose -f docker-compose.prod.yml"
$C up -d --build
$C exec -T app composer install --no-dev --optimize-autoloader --no-interaction
$C exec -T app chown -R www-data:www-data storage bootstrap/cache
grep -q "^APP_KEY=base64" .env || $C exec -T app php artisan key:generate --force
$C exec -T app php artisan storage:link || true
$C exec -T app php artisan migrate --force
$C exec -T app php artisan db:seed --force
$C exec -T app php artisan optimize

echo
echo "Installation terminée : $(grep ^APP_URL .env | cut -d= -f2)"
