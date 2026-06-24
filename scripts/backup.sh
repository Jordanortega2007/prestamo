#!/usr/bin/env bash
set -euo pipefail

# ============================================
# Créditos Fáciles - Backup Automatizado
# Uso: bash scripts/backup.sh
#
# Realiza:
#   1. Dump completo de MySQL (comprimido)
#   2. Backup de archivos (uploads/, storage/)
#   3. Rotación: conserva últimos 30 días
#   4. Notificación en caso de error
# ============================================

APP_DIR="/var/www/creditosfaciles"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/creditosfaciles}"
DB_HOST="${DB_HOST:-db}"
DB_USER="${DB_USER:-creditos_user}"
DB_PASS="${DB_PASS:-}"
DB_NAME="${DB_NAME:-creditosfaciles_db}"
DB_ROOT_PASS="${DB_ROOT_PASS:-}"
RETENTION_DAYS="${RETENTION_DAYS:-30}"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
LOG_FILE="$BACKUP_DIR/backup_${TIMESTAMP}.log"

mkdir -p "$BACKUP_DIR"
exec > >(tee -a "$LOG_FILE") 2>&1

echo "========================================"
echo "  Backup started: $(date)"
echo "========================================"

# 1. Database backup
echo "[1/3] Database dump..."
DUMP_FILE="$BACKUP_DIR/db_${TIMESTAMP}.sql.gz"

# Try Docker container first, fall back to local mysql
if docker inspect creditosfaciles_db &>/dev/null; then
    docker exec creditosfaciles_db mysqldump \
        -u root -p"${DB_ROOT_PASS}" \
        --single-transaction \
        --routines \
        --triggers \
        --events \
        --quick \
        --lock-tables=false \
        "$DB_NAME" 2>/dev/null | gzip > "$DUMP_FILE"
elif command -v mysqldump &>/dev/null; then
    mysqldump -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" \
        --single-transaction \
        --routines \
        --triggers \
        --events \
        --quick \
        "$DB_NAME" | gzip > "$DUMP_FILE"
else
    echo "ERROR: No MySQL client available"
    exit 1
fi

DUMP_SIZE=$(stat -c%s "$DUMP_FILE" 2>/dev/null || stat -f%z "$DUMP_FILE" 2>/dev/null)
echo "  -> db_${TIMESTAMP}.sql.gz ($(numfmt --to=iec $DUMP_SIZE 2>/dev/null || echo ${DUMP_SIZE}B))"

# 2. Files backup
echo "[2/3] Files backup..."
FILES_FILE="$BACKUP_DIR/files_${TIMESTAMP}.tar.gz"

if [ -d "$APP_DIR/uploads" ] || [ -d "$APP_DIR/storage" ]; then
    tar -czf "$FILES_FILE" \
        -C "$APP_DIR" uploads storage 2>/dev/null || true
    FILES_SIZE=$(stat -c%s "$FILES_FILE" 2>/dev/null || stat -f%z "$FILES_FILE" 2>/dev/null)
    echo "  -> files_${TIMESTAMP}.tar.gz ($(numfmt --to=iec $FILES_SIZE 2>/dev/null || echo ${FILES_SIZE}B))"
else
    echo "  -> No files to backup (uploads/ and storage/ not found)"
    touch "$FILES_FILE"
fi

# 3. Rotation
echo "[3/3] Rotation (keeping $RETENTION_DAYS days)..."
REMOVED=0
for prefix in db_ files_ backup_; do
    find "$BACKUP_DIR" -maxdepth 1 -name "${prefix}*" -type f -mtime +$RETENTION_DAYS -delete 2>/dev/null && \
    REMOVED=$((REMOVED + 1))
done
echo "  -> Removed old backups: $REMOVED files"

# 4. Summary
DUMP_SIZE="$(numfmt --to=iec $(stat -c%s "$DUMP_FILE" 2>/dev/null || stat -f%z "$DUMP_FILE" 2>/dev/null) 2>/dev/null || echo '?')"
FILES_SIZE="$(numfmt --to=iec $(stat -c%s "$FILES_FILE" 2>/dev/null || stat -f%z "$FILES_FILE" 2>/dev/null) 2>/dev/null || echo '?')"
echo ""
echo "========================================"
echo "  Backup complete: $(date)"
echo "  DB:   $DUMP_SIZE  → $DUMP_FILE"
echo "  Files: $FILES_SIZE  → $FILES_FILE"
echo "  Log:  $LOG_FILE"
echo "========================================"
