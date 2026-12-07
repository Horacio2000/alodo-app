#!/usr/bin/env bash
# Met en ligne la dernière version de la branche main (voir docs/deploiement-vps.md).
# À lancer sur le serveur, en tant qu'utilisateur « alodo » :  bash /var/www/alodo/deploy.sh
#
# Principe : chaque version va dans son propre dossier (releases/20270110-0930).
# On prépare tout à côté, et seulement à la fin on fait pointer « current » vers la nouvelle version.
# Si une étape échoue, le site continue de tourner sur l'ancienne version.
set -euo pipefail

APP=/var/www/alodo
REPO=https://github.com/Horacio2000/alodo-app.git
RELEASE=$APP/releases/$(date +%Y%m%d-%H%M%S)

echo "→ Téléchargement du code dans $RELEASE"
git clone --depth 1 --branch main "$REPO" "$RELEASE"

# Le .env et les fichiers envoyés (photos, PDF) sont partagés entre les versions.
ln -s "$APP/shared/.env" "$RELEASE/.env"
rm -rf "$RELEASE/storage"
ln -s "$APP/shared/storage" "$RELEASE/storage"

cd "$RELEASE"
echo "→ Dépendances PHP (sans les outils de développement)"
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

echo "→ CSS et JS"
npm ci --no-audit --no-fund
npm run build
rm -rf node_modules

echo "→ Sauvegarde avant migration, puis migration"
php artisan alodo:sauvegarde
php artisan migrate --force

echo "→ Caches de production"
php artisan storage:link
php artisan optimize

echo "→ Bascule vers la nouvelle version"
ln -sfn "$RELEASE" "$APP/current"
sudo systemctl reload php8.3-fpm

# On garde les 5 dernières versions pour pouvoir revenir en arrière.
ls -1dt "$APP"/releases/* | tail -n +6 | xargs -r rm -rf

echo "✓ Version en ligne : $(basename "$RELEASE")"
