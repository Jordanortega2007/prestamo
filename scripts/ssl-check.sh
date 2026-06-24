#!/usr/bin/env bash
set -euo pipefail

# ============================================
# SSL Certificate Expiry Checker
# Uso: bash scripts/ssl-check.sh
# Exit code: 0=ok, 1=warning, 2=expired
# ============================================

SSL_DIR="$(cd "$(dirname "$0")/../docker/ssl" && pwd)"
CERT="$SSL_DIR/fullchain.pem"
WARN_DAYS="${WARN_DAYS:-30}"
CRIT_DAYS="${CRIT_DAYS:-7}"

if [ ! -f "$CERT" ]; then
    CERT="$SSL_DIR/cert.pem"
fi

if [ ! -f "$CERT" ]; then
    echo "SSL CRITICAL: No certificate found in $SSL_DIR"
    exit 2
fi

EXPIRY_DATE=$(openssl x509 -in "$CERT" -noout -enddate 2>/dev/null | cut -d= -f2)
if [ -z "$EXPIRY_DATE" ]; then
    echo "SSL CRITICAL: Cannot parse certificate"
    exit 2
fi

EXPIRY_EPOCH=$(date -d "$EXPIRY_DATE" +%s 2>/dev/null || date -j -f "%b %d %H:%M:%S %Y %Z" "$EXPIRY_DATE" +%s 2>/dev/null)
NOW_EPOCH=$(date +%s)
DAYS_LEFT=$(( (EXPIRY_EPOCH - NOW_EPOCH) / 86400 ))

DOMAINS=$(openssl x509 -in "$CERT" -noout -ext subjectAltName 2>/dev/null | grep -oP 'DNS:\K[^,]+' | tr '\n' ' ')
ISSUER=$(openssl x509 -in "$CERT" -noout -issuer 2>/dev/null | sed 's/issuer= //')

if [ "$DAYS_LEFT" -lt 0 ]; then
    echo "SSL EXPIRED: Certificate expired $(( -DAYS_LEFT )) days ago ($EXPIRY_DATE)"
    exit 2
elif [ "$DAYS_LEFT" -lt "$CRIT_DAYS" ]; then
    echo "SSL CRITICAL: $DAYS_LEFT days until expiry ($EXPIRY_DATE)"
    exit 2
elif [ "$DAYS_LEFT" -lt "$WARN_DAYS" ]; then
    echo "SSL WARNING: $DAYS_LEFT days until expiry ($EXPIRY_DATE)"
    exit 1
else
    echo "SSL OK: $DAYS_LEFT days until expiry ($EXPIRY_DATE)"
    echo "  Domains: $DOMAINS"
    echo "  Issuer:  $ISSUER"
    exit 0
fi
