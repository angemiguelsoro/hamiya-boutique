#!/usr/bin/env bash
# Mise à jour : récupère la dernière version GitHub et l'applique.
# Usage : bash scripts/deploy.sh
set -euo pipefail
cd "$(dirname "$0")/.."

C="docker compose -f docker-compose.prod.yml"
bash scripts/backup.sh            # sauvegarde avant toute mise à jour
git pull --ff-only
$C up -d --build
$C exec -T app composer install --no-dev --optimize-autoloader --no-interaction
$C exec -T app chown -R www-data:www-data storage bootstrap/cache
$C exec -T app php artisan migrate --force
$C exec -T app php artisan optimize
echo "Mise à jour terminée."
