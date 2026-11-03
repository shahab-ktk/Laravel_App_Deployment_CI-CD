#!/usr/bin/env bash
set -Eeuo pipefail

BASE="/var/www/sabzicart_laravel"
RELEASE_ID="${1:?Usage: deploy-release.sh RELEASE_ID}"
RELEASE="$BASE/releases/$RELEASE_ID"
CURRENT="$BASE/current"
SHARED="$BASE/shared"
APP_HOST="${APP_HOST:-_}"

[[ "$RELEASE_ID" =~ ^[A-Za-z0-9._-]+$ ]] || { echo "Invalid release id" >&2; exit 2; }
[[ "$APP_HOST" =~ ^[A-Za-z0-9._-]+$ ]] || { echo "Invalid APP_HOST value" >&2; exit 2; }
test -d "$RELEASE"
test -f "$SHARED/.env"
mkdir -p "$SHARED/storage/app/public" "$SHARED/storage/framework/cache/data" \
    "$SHARED/storage/framework/sessions" "$SHARED/storage/framework/views" \
    "$SHARED/storage/logs"

# Link persistent environment and writable storage into this immutable release.
ln -sfn "$SHARED/.env" "$RELEASE/.env"
rm -rf "$RELEASE/storage"
ln -s "$SHARED/storage" "$RELEASE/storage"
mkdir -p "$RELEASE/bootstrap/cache"
chgrp -R www-data "$RELEASE/bootstrap/cache"
chmod -R ug+rwX "$RELEASE/bootstrap/cache"
chgrp -R www-data "$SHARED/storage"
chmod -R ug+rwX "$SHARED/storage"
find "$SHARED/storage" -type d -exec chmod g+s {} +

cd "$RELEASE"
composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache

# IMPORTANT: take and verify a restorable MySQL backup before deploying schema changes.
php artisan migrate --force

OLD=""
if [[ -L "$CURRENT" ]]; then OLD="$(readlink -f "$CURRENT")"; fi
ln -sfn "$RELEASE" "$CURRENT"

php artisan queue:restart || true
sudo /usr/bin/systemctl reload php8.3-fpm
sudo /usr/bin/systemctl reload nginx

if ! curl --fail --silent --show-error --max-time 15 \
    -H "Host: $APP_HOST" http://127.0.0.1/ >/dev/null; then
    echo "Health check failed for host $APP_HOST; rolling back code symlink." >&2
    if [[ -n "$OLD" ]]; then ln -sfn "$OLD" "$CURRENT"; fi
    sudo /usr/bin/systemctl reload php8.3-fpm
    sudo /usr/bin/systemctl reload nginx
    exit 1
fi

# Keep the five newest release directories; never remove current.
cd "$BASE/releases"
find . -mindepth 1 -maxdepth 1 -type d -printf '%T@ %p\n' \
    | sort -nr | tail -n +6 | cut -d' ' -f2- \
    | while IFS= read -r old_release; do rm -rf -- "$old_release"; done

echo "SabziCart release $RELEASE_ID activated successfully."
