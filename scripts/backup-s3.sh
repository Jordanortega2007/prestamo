#!/usr/bin/env bash
set -euo pipefail

# ============================================
# Backup Sync to S3-compatible Storage
# Uso: bash scripts/backup-s3.sh [profile]
#
# Requisitos: rclone instalado y configurado
#   rclone config  # agregar remote (s3, b2, gcs, etc.)
#
# Soporta: AWS S3, Backblaze B2, Google Cloud Storage,
#          Wasabi, DigitalOcean Spaces, MinIO
# ============================================

BACKUP_DIR="${BACKUP_DIR:-/var/backups/creditosfaciles}"
RCLONE_REMOTE="${RCLONE_REMOTE:-s3:creditosfaciles-backup}"
RCLONE_PROFILE="${1:-default}"
RETENTION_DAYS="${RETENTION_CLOUD:-90}"
LOG_FILE="$BACKUP_DIR/sync_$(date +%Y%m%d_%H%M%S).log"

echo "========================================"
echo "  Backup sync to $RCLONE_REMOTE"
echo "  Profile: $RCLONE_PROFILE"
echo "========================================"

# 1. Verify rclone
if ! command -v rclone &>/dev/null; then
    echo "ERROR: rclone not installed."
    echo "Install: curl https://rclone.org/install.sh | sudo bash"
    echo "Config:  rclone config"
    exit 1
fi

# 2. Sync local backups to cloud
echo "[1/2] Syncing to $RCLONE_REMOTE..."
rclone sync "$BACKUP_DIR" "$RCLONE_REMOTE" \
    --progress \
    --transfers 4 \
    --checkers 8 \
    --verbose \
    --log-file "$LOG_FILE" \
    --exclude "*.log"

echo "  -> Sync complete"

# 3. Cloud rotation (delete files older than N days)
echo "[2/2] Cloud rotation ($RETENTION_DAYS days)..."
rclone delete "$RCLONE_REMOTE" \
    --min-age "${RETENTION_DAYS}d" \
    --verbose 2>&1 | tail -5 || true

echo ""
echo "========================================"
echo "  Sync complete: $(date)"
echo "  Remote: $RCLONE_REMOTE"
echo "  Log:    $LOG_FILE"
echo "========================================"
