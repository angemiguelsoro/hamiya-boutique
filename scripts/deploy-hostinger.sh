#!/usr/bin/env bash
# Déploiement sur un hébergement mutualisé Hostinger (sans Docker).
#   Première installation : bash scripts/deploy-hostinger.sh --premiere
#   Mise à jour          : bash scripts/deploy-hostinger.sh
set -euo pipefail
cd "$(dirname "$0")/.."

# --- PHP 8.3 minimum (la version en ligne de commande peut différer de celle du site)
is84() { "$1" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' 2>/dev/null; }
PHP="${PHP_BIN:-php}"
if ! is84 "$PHP"; then
    for c in /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /opt/alt/php85/usr/bin/php php8.4 php84 php8.3 php83; do
        if command -v "$c" >/dev/null 2>&1 && is84 "$c"; then PHP="$c"; break; fi
    done
fi
is84 "$PHP" || { echo "PHP 8.3 ou plus introuvable en ligne de commande. Indiquez-le : PHP_BIN=/chemin/php bash $0"; exit 1; }
echo "PHP utilisé : $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

# --- Composer (celui de Hostinger, sinon téléchargé dans ~/composer.phar)
COMPOSER="$HOME/composer.phar"
if [ ! -f "$COMPOSER" ]; then
    if command -v composer >/dev/null 2>&1 && head -c 200 "$(command -v composer)" | grep -q "php"; then
        COMPOSER="$(command -v composer)"
    else
        curl -sS https://getcomposer.org/installer | "$PHP" -- --install-dir="$HOME" --filename=composer.phar
    fi
fi

[ -f .env ] || { echo "Créez d'abord le fichier .env : cp .env.hostinger.example .env && nano .env"; exit 1; }
grep -qE "^[^#]*=.*change_me" .env && { echo "Le fichier .env contient encore des valeurs change_me : remplacez-les."; exit 1; }

# Avec le déploiement Git automatique de Hostinger, le code est déjà à jour
if [ "${1:-}" != "--premiere" ] && [ -d .git ] && git remote get-url origin >/dev/null 2>&1; then
    git pull --ff-only || echo "(git pull ignoré : code déjà mis à jour par Hostinger)"
fi

"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction
chmod -R ug+rwX storage bootstrap/cache

if [ "${1:-}" = "--premiere" ]; then
    grep -q "^APP_KEY=base64" .env || "$PHP" artisan key:generate --force
    "$PHP" artisan storage:link || true
    "$PHP" artisan migrate --force
    "$PHP" artisan db:seed --force
else
    "$PHP" artisan migrate --force
fi
"$PHP" artisan optimize:clear
"$PHP" artisan config:cache   # pas de cache des routes : compatible avec le déploiement automatique

echo
echo "Terminé : $(grep ^APP_URL .env | cut -d= -f2)"
