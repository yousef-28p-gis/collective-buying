#!/usr/bin/env bash
set -Eeuo pipefail

BACKUP="${1:-}"

if [[ -z "$BACKUP" ]]; then
    echo "Usage: restore-drill.sh /path/to/backup.dump"
    exit 2
fi

if [[ ! -f "$BACKUP" ]]; then
    echo "ERROR: Backup file not found."
    exit 2
fi

BACKUP="$(realpath "$BACKUP")"

case "$BACKUP" in
    /var/backups/*|/var/lib/postgresql/backups/*|/var/www/collective-buying/storage/app/backups/*)
        ;;
    *)
        echo "ERROR: Backup must be inside an approved backup directory."
        exit 3
        ;;
esac

if ! command -v pg_restore >/dev/null 2>&1; then
    echo "ERROR: pg_restore unavailable."
    exit 4
fi

if ! command -v createdb >/dev/null 2>&1; then
    echo "ERROR: createdb unavailable."
    exit 4
fi

if ! command -v psql >/dev/null 2>&1; then
    echo "ERROR: psql unavailable."
    exit 4
fi

CHECKSUM_FILE="${BACKUP}.sha256"

if [[ ! -f "$CHECKSUM_FILE" ]]; then
    echo "ERROR: SHA256 checksum file missing."
    exit 5
fi

EXPECTED="$(awk '{print $1}' "$CHECKSUM_FILE")"
ACTUAL="$(sha256sum "$BACKUP" | awk '{print $1}')"

if [[ "$EXPECTED" != "$ACTUAL" ]]; then
    echo "ERROR: Backup checksum mismatch."
    exit 5
fi

if ! pg_restore --list "$BACKUP" >/dev/null; then
    echo "ERROR: Backup archive is unreadable."
    exit 6
fi

DB_NAME="collective_buying_restore_drill_$(date +%Y%m%d_%H%M%S)"

if ! [[ "$DB_NAME" =~ ^collective_buying_restore_drill_[0-9]{8}_[0-9]{6}$ ]]; then
    echo "ERROR: Invalid target database name."
    exit 7
fi

EXISTS="$(psql -d postgres -tAc \
    "SELECT COUNT(*) FROM pg_database WHERE datname = '$DB_NAME'")"

if [[ "$EXISTS" != "0" ]]; then
    echo "ERROR: Target database already exists. Refusing to overwrite."
    exit 8
fi

echo "Creating isolated database: $DB_NAME"

createdb "$DB_NAME"

echo "Restoring backup..."

if ! pg_restore \
    --no-owner \
    --no-privileges \
    --exit-on-error \
    --dbname="$DB_NAME" \
    "$BACKUP"; then

    echo "RESTORE FAILED."
    echo "The isolated database was retained for investigation:"
    echo "$DB_NAME"
    exit 9
fi

echo "Checking restored database..."

TABLE_COUNT="$(psql -d "$DB_NAME" -v ON_ERROR_STOP=1 -tAc \
    "SELECT COUNT(*)
     FROM information_schema.tables
     WHERE table_schema = 'public'
     AND table_type = 'BASE TABLE'")"

if [[ "$TABLE_COUNT" -lt 1 ]]; then
    echo "ERROR: No restored tables found."
    exit 10
fi

REPORT_DIR="/var/www/collective-buying/storage/app/backup-verification"
mkdir -p "$REPORT_DIR"

REPORT="$REPORT_DIR/restore-drill-$(date +%Y%m%d-%H%M%S).json"

cat > "$REPORT" <<JSON
{
  "created_at": "$(date -Is)",
  "backup": "$BACKUP",
  "database": "$DB_NAME",
  "checksum": "verified",
  "archive": "readable",
  "restore": "completed",
  "table_count": $TABLE_COUNT,
  "status": "restored",
  "database_retained": true
}
JSON

echo "=================================="
echo "RESTORE DRILL COMPLETED"
echo "Database: $DB_NAME"
echo "Tables: $TABLE_COUNT"
echo "Report: $REPORT"
echo "=================================="
echo "The isolated database has NOT been deleted."
