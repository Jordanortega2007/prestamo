#!/usr/bin/env bash
set -euo pipefail

# ============================================
# SSL Setup (Docker) — acme.sh en contenedor
# Uso: bash scripts/ssl-setup-docker.sh [email] [domain]
# ============================================

SSL_DIR="$(cd "$(dirname "$0")/../docker/ssl" && pwd)"
DOMAIN="${2:-creditosfaciles.co}"
EMAIL="${1:-admin@$DOMAIN}"

echo "========================================"
echo "  SSL Setup (Docker) - Let's Encrypt"
echo "  Domain: $DOMAIN"
echo "  Email:  $EMAIL"
echo "  SSL Dir: $SSL_DIR"
echo "========================================"

mkdir -p "$SSL_DIR"

# Stop nginx temporarily to free port 80
echo "[1/4] Stopping web server to free port 80..."
docker stop creditosfaciles_app 2>/dev/null || true

# Run acme.sh in Docker container
echo "[2/4] Issuing certificate via acme.sh Docker..."
docker run --rm \
    -v "$SSL_DIR:/acme.sh/ssl" \
    -p 80:80 \
    -e CF_Token="${CF_Token:-}" \
    -e DO_API_KEY="${DO_API_KEY:-}" \
    neilpang/acme.sh \
    --issue -d "$DOMAIN" -d "www.$DOMAIN" \
    --standalone \
    --cert-home /acme.sh/ssl \
    --key-file /acme.sh/ssl/key.pem \
    --cert-file /acme.sh/ssl/cert.pem \
    --fullchain-file /acme.sh/ssl/fullchain.pem \
    --reloadcmd "docker exec creditosfaciles_app nginx -s reload 2>/dev/null || true" \
    --server letsencrypt \
    --accountemail "$EMAIL"

# Restart nginx
echo "[3/4] Restarting web server..."
docker start creditosfaciles_app 2>/dev/null || true
sleep 3

# Verify
echo "[4/4] Verifying certificate..."
if [ -f "$SSL_DIR/cert.pem" ] && [ -f "$SSL_DIR/key.pem" ]; then
    EXPIRY=$(openssl x509 -in "$SSL_DIR/cert.pem" -noout -enddate 2>/dev/null | cut -d= -f2)
    echo "  -> Expires: $EXPIRY"
else
    echo "ERROR: Certificate files not found"
    exit 1
fi

echo ""
echo "========================================"
echo "  SSL setup complete!"
echo "  Certs: $SSL_DIR"
echo "  To set up auto-renewal cron:"
echo "    crontab -e"
echo "    # Add:"
echo "    0 3 * * * docker run --rm -v $SSL_DIR:/acme.sh/ssl neilpang/acme.sh --cron --cert-home /acme.sh/ssl 2>&1 | logger -t acme.sh"
echo "========================================"
