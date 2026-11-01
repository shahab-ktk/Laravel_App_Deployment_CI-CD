#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

DB_HOST="10.20.0.20"
DB_NAME="sabzicart"
DEST="/var/backups/sabzicart"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
TMP="$DEST/.${DB_NAME}_${STAMP}.sql.gz.tmp"
FINAL="$DEST/${DB_NAME}_${STAMP}.sql.gz"

mkdir -p "$DEST"

# dbbackup must be a restricted SSH account whose forced command only permits
# this approved mysqldump operation. Configure SSH host-key verification.
ssh -o BatchMode=yes -o StrictHostKeyChecking=yes "dbbackup@$DB_HOST" "backup-request" \
  | gzip -9 > "$TMP"

gzip -t "$TMP"
mv "$TMP" "$FINAL"
sha256sum "$FINAL" > "$FINAL.sha256"

# Keep 14 days locally; copy encrypted copies off-host for disaster recovery.
find "$DEST" -type f -name 'sabzicart_*.sql.gz' -mtime +14 -delete
find "$DEST" -type f -name 'sabzicart_*.sql.gz.sha256' -mtime +14 -delete
