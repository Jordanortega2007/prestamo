#!/usr/bin/env bash
set -euo pipefail

# ============================================
# SSL Setup: acme.sh + Let's Encrypt
# Uso: bash scripts/ssl-setup.sh [email] [domain]
#   email: para notificaciones de expiración
#   domain: dominio a certificar (default: creditosfaciles.co)
# ============================================

ACME_HOME="${ACME_HOME:-/root/.acme.sh}"
SSL_DIR="$(cd "$(dirname "$0")/../docker/ssl" && pwd)"
DOMAIN="${2:-creditosfaciles.co}"
EMAIL="${1:-admin@$DOMAIN}"
WILDCARD="${WILDCARD:-false}"

echo "========================================"
echo "  SSL Setup - Let's Encrypt"
echo "  Domain: $DOMAIN"
echo "  Email:  $EMAIL"
echo "  SSL Dir: $SSL_DIR"
echo "========================================"

# 1. Install acme.sh if not present
if [ ! -f "$ACME_HOME/acme.sh" ]; then
    echo "[1/5] Installing acme.sh..."
    curl https://get.acme.sh | sh -s email="$EMAIL"
else
    echo "[1/5] acme.sh already installed, upgrading..."
    "$ACME_HOME/acme.sh" --upgrade
fi

alias acme="$ACME_HOME/acme.sh"

# 2. Choose challenge mode
echo ""
echo "Select challenge mode:"
echo "  1) HTTP-01 (standalone) — requiere puerto 80 libre"
echo "  2) DNS-01 (manual) — requiere API de DNS"
echo "  3) Webroot — apunta a directorio web"
read -rp "Mode [1]: " MODE
MODE="${MODE:-1}"

case "$MODE" in
    1)
        echo "[2/5] Issuing cert via HTTP-01 (standalone)..."
        echo "  -> Ensure port 80 is free (stop nginx temporarily)"
        if command -v systemctl &>/dev/null; then
            systemctl stop nginx 2>/dev/null || true
            docker stop creditosfaciles_app 2>/dev/null || true
        fi
        sleep 2

        if [ "$WILDCARD" = "true" ]; then
            acme --issue --standalone -d "$DOMAIN" -d "*.$DOMAIN"
        else
            acme --issue --standalone -d "$DOMAIN" -d "www.$DOMAIN"
        fi

        if command -v systemctl &>/dev/null; then
            systemctl start nginx 2>/dev/null || true
            docker start creditosfaciles_app 2>/dev/null || true
        fi
        ;;
    2)
        echo "[2/5] Issuing cert via DNS-01..."
        echo "  -> Set DNS API vars first, e.g.:"
        echo "     export CF_Token='...'       (Cloudflare)"
        echo "     export DO_API_KEY='...'     (DigitalOcean)"
        echo "     export AWS_ACCESS_KEY_ID='...' (Route53)"
        echo ""
        if [ "$WILDCARD" = "true" ]; then
            acme --issue --dns dns_cf -d "$DOMAIN" -d "*.$DOMAIN"
        else
            acme --issue --dns dns_cf -d "$DOMAIN" -d "www.$DOMAIN"
        fi
        ;;
    3)
        WEBROOT="${WEBROOT:-/var/www/html}"
        echo "[2/5] Issuing cert via webroot: $WEBROOT..."
        if [ "$WILDCARD" = "true" ]; then
            echo "WARNING: Wildcard certs require DNS-01 mode"
            exit 1
        fi
        acme --issue --webroot "$WEBROOT" -d "$DOMAIN" -d "www.$DOMAIN"
        ;;
esac

# 3. Install certs to nginx SSL directory
echo "[3/5] Installing certificates to $SSL_DIR..."
mkdir -p "$SSL_DIR"

acme --install-cert -d "$DOMAIN" \
    --cert-file      "$SSL_DIR/cert.pem" \
    --key-file       "$SSL_DIR/key.pem" \
    --fullchain-file "$SSL_DIR/fullchain.pem" \
    --reloadcmd      "nginx -s reload 2>/dev/null || docker exec creditosfaciles_app nginx -s reload 2>/dev/null || true"

# 4. Verify certs
echo "[4/5] Verifying certificates..."
if [ -f "$SSL_DIR/cert.pem" ] && [ -f "$SSL_DIR/key.pem" ]; then
    echo "  -> Cert: $SSL_DIR/cert.pem"
    echo "  -> Key:  $SSL_DIR/key.pem"
    EXPIRY=$(openssl x509 -in "$SSL_DIR/cert.pem" -noout -enddate 2>/dev/null | cut -d= -f2)
    echo "  -> Expires: $EXPIRY"
else
    echo "ERROR: Certificate files not found in $SSL_DIR"
    exit 1
fi

# 5. Set up auto-renewal (acme.sh does this automatically)
echo "[5/5] Auto-renewal status:"
"$ACME_HOME/acme.sh" --cron --force 2>/dev/null || true

echo ""
echo "========================================"
echo "  SSL setup complete!"
echo "  Certs installed to: $SSL_DIR"
echo "  Auto-renewal: daily via systemd timer"
echo "  Test: curl -I https://$DOMAIN"
echo "========================================"
