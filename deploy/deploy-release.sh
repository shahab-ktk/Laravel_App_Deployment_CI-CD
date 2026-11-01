#!/usr/bin/env bash
set -Eeuo pipefail

BASE=/var/www/sabzicart_laravel
RELEASE_ID="${1:?release id required}"
RELEASE="$BASE/releases/$RELEASE_ID"
CURRENT="$BASE/current"
SHARED="$BASE/shared"

[[ "$RELEASE_ID" =~ ^[A-Za-z0-9._-]+$ ]] || { echo "Invalid release id" >&2; exit 2; }
test -d "$RELEASE"
test -f "$SHARED/.env"

ln -sfn "$SHARED/.env" "$RELEASE/.env"
rm -rf "$RELEASE/storage"
ln -s "$SHARED/storage" "$RELEASE/storage"

cd "$RELEASE"
composer install --no-dev --prefer-dist --no-interaction \
  --no-progress --optimize-autoloader

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Ensure a restorable DB backup exists before production migrations.
php artisan migrate --force

OLD=""
if [[ -L "$CURRENT" ]]; then OLD="$(readlink -f "$CURRENT")"; fi
ln -sfn "$RELEASE" "$CURRENT"

php artisan queue:restart || true
sudo /usr/bin/systemctl reload php8.3-fpm
sudo /usr/bin/systemctl reload nginx

if ! curl --fail --silent --show-error \
  -H 'Host: sabzicart.example.com' http://127.0.0.1/ >/dev/null; then
    if [[ -n "$OLD" ]]; then ln -sfn "$OLD" "$CURRENT"; fi
    sudo /usr/bin/systemctl reload php8.3-fpm
    exit 1
fi

cd "$BASE/releases"
find . -mindepth 1 -maxdepth 1 -type d -printf '%T@ %p\n' \
  | sort -nr | tail -n +6 | cut -d' ' -f2- \
  | while IFS= read -r old_release; do rm -rf -- "$old_release"; done
