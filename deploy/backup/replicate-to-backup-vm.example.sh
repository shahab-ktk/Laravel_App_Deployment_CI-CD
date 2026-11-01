#!/usr/bin/env bash
set -Eeuo pipefail

# Install age on the APP VM. Keep only the public recipient key here.
# The matching private identity stays offline or on the secured backup host.
SOURCE_DIR="/var/backups/sabzicart"
STAGING_DIR="/var/backups/sabzicart-encrypted"
BACKUP_HOST="10.20.0.30"
AGE_RECIPIENT="age1REPLACE_WITH_BACKUP_SERVER_RECIPIENT_PUBLIC_KEY"

mkdir -p "$STAGING_DIR"
LATEST="$(find "$SOURCE_DIR" -maxdepth 1 -type f -name 'sabzicart_*.sql.gz' -printf '%T@ %p\n' | sort -nr | head -n1 | cut -d' ' -f2-)"
test -n "$LATEST"
FILE="$(basename "$LATEST")"
age -r "$AGE_RECIPIENT" -o "$STAGING_DIR/$FILE.age" "$LATEST"
sha256sum "$STAGING_DIR/$FILE.age" > "$STAGING_DIR/$FILE.age.sha256"
rsync -av --partial --protect-args "$STAGING_DIR/$FILE.age" "$STAGING_DIR/$FILE.age.sha256" \
  "backupwriter@$BACKUP_HOST:/srv/backups/sabzicart/incoming/"
