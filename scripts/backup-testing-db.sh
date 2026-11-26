#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="/var/www/collective-buying"
BACKUP_DIR="$APP_DIR/storage/app/backups"

DB_NAME="${DB_NAME:-collective_buying_test}"
DB_USER="${DB_USER:-collective_app}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"

if [[ "$DB_NAME" != "collective_buying_test" ]]; then
    echo "رفض التنفيذ: هذا السكربت مخصص لقاعدة الاختبار فقط."
    exit 1
fi

if ! command -v pg_dump >/dev/null 2>&1; then
    echo "pg_dump غير مثبت."
    exit 1
fi

if ! command -v pg_restore >/dev/null 2>&1; then
    echo "pg_restore غير مثبت."
    exit 1
fi

mkdir -p "$BACKUP_DIR"
chmod 750 "$BACKUP_DIR"

TIMESTAMP="$(date +%Y%m%d-%H%M%S)"
TEMP_FILE="$BACKUP_DIR/.testing-$TIMESTAMP.dump.tmp"
FINAL_FILE="$BACKUP_DIR/testing-$TIMESTAMP.dump"

cleanup() {
    rm -f "$TEMP_FILE"
}
trap cleanup EXIT

echo "إنشاء نسخة احتياطية لقاعدة الاختبار فقط..."

PGPASSWORD="" pg_dump \
    --host="$DB_HOST" \
    --port="$DB_PORT" \
    --username="$DB_USER" \
    --dbname="$DB_NAME" \
    --format=custom \
    --no-owner \
    --no-acl \
    --file="$TEMP_FILE"

pg_restore --list "$TEMP_FILE" >/dev/null

mv "$TEMP_FILE" "$FINAL_FILE"
chmod 640 "$FINAL_FILE"

sha256sum "$FINAL_FILE" > "$FINAL_FILE.sha256"
chmod 640 "$FINAL_FILE.sha256"

echo "تم إنشاء النسخة والتحقق من بنيتها:"
echo "$FINAL_FILE"
echo "SHA256:"
sha256sum "$FINAL_FILE"

trap - EXIT
