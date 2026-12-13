#!/usr/bin/env bash
# Sauvegarde de la base + photos des produits dans ./backups (14 derniers jours conservés).
# Automatique chaque nuit : crontab -e  puis ajouter :
#   0 2 * * * bash /home/ubuntu/hamiya-boutique/scripts/backup.sh >> /home/ubuntu/backup.log 2>&1
set -euo pipefail
cd "$(dirname "$0")/.."

mkdir -p backups
STAMP=$(date +%F_%H%M)
docker compose -f docker-compose.prod.yml exec -T db sh -c \
    'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines "$MYSQL_DATABASE"' \
    | gzip > "backups/db_$STAMP.sql.gz"
tar -czf "backups/photos_$STAMP.tar.gz" -C storage/app public 2>/dev/null || true
find backups -type f -mtime +14 -delete
echo "Sauvegarde : backups/db_$STAMP.sql.gz"
