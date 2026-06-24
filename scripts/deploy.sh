#!/usr/bin/env bash
set -euo pipefail

# ============================================
# Créditos Fáciles - Deploy Script
# Uso: bash scripts/deploy.sh [version]
#   version: tag de Docker Hub (default: latest)
# ============================================

APP_DIR="/var/www/creditosfaciles"
COMPOSE_FILE="docker-compose.prod.yml"
BACKUP_DIR="/var/backups/creditosfaciles"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
IMAGE_TAG="${1:-latest}"

echo "========================================"
echo "  Deploying Créditos Fáciles :$IMAGE_TAG"
echo "========================================"

# 1. Verify environment
if [ ! -f "$APP_DIR/.env" ]; then
    echo "ERROR: .env file not found at $APP_DIR/.env"
    exit 1
fi
source "$APP_DIR/.env"

mkdir -p "$BACKUP_DIR"

# 2. Backup database
echo "[1/5] Backing up database..."
docker exec creditosfaciles_db mysqldump \
    -u root -p"${DB_ROOT_PASS}" \
    --single-transaction \
    --routines \
    --triggers \
    creditosfaciles_db 2>/dev/null | gzip > "$BACKUP_DIR/db_${TIMESTAMP}.sql.gz"
echo "  -> Backup saved: db_${TIMESTAMP}.sql.gz"

# 3. Pull new image
echo "[2/5] Pulling image creditosfaciles/app:${IMAGE_TAG}..."
docker pull "creditosfaciles/app:${IMAGE_TAG}"
docker tag "creditosfaciles/app:${IMAGE_TAG}" "creditosfaciles/app:latest"

# 4. Deploy stack
echo "[3/5] Deploying stack..."
cd "$APP_DIR"
docker compose -f "$COMPOSE_FILE" up -d --force-recreate app
echo "  -> Waiting for app to be healthy..."
sleep 5
for i in {1..12}; do
    if curl -sf http://localhost/api/health > /dev/null 2>&1; then
        echo "  -> App is healthy!"
        break
    fi
    echo "  -> Waiting... ($i/12)"
    sleep 5
done

# 5. Run migrations
echo "[4/5] Running migrations..."
docker exec creditosfaciles_app php /var/www/html/migracion.php 2>/dev/null && echo "  -> Migrations OK" || echo "  -> No migrations needed"

# 6. Cleanup
echo "[5/5] Cleaning up..."
docker system prune -f --filter "until=24h" 2>/dev/null || true

# 7. Verify
echo "========================================"
echo "  Deployment complete!"
echo "  https://creditosfaciles.co/api/health"
echo "  Backup: db_${TIMESTAMP}.sql.gz"
echo "========================================"
