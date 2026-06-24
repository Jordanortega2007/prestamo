#!/usr/bin/env bash
# ============================================
# GitHub Secrets Setup Guide
# Run this once after pushing to GitHub
# ============================================
# First, install gh CLI and authenticate:
#   gh auth login
#
# Then run:
#   bash scripts/setup-github-secrets.sh
# ============================================

REPO="creditosfaciles/creditosfaciles"
echo "Setting up secrets for $REPO"
echo ""

# Generate a secure random JWT secret if not provided
JWT_SECRET=${JWT_SECRET:-$(openssl rand -hex 64)}

# Prompt for each secret
read -sp "DOCKER_USERNAME: " DOCKER_USERNAME
echo ""
read -sp "DOCKER_PASSWORD: " DOCKER_PASSWORD
echo ""
read -sp "VPS_HOST: " VPS_HOST
echo ""
read -sp "VPS_USER: " VPS_USER
echo ""
read -sp "VPS_SSH_KEY (paste path OR contents): " VPS_SSH_KEY
echo ""
read -sp "VPS_PORT [22]: " VPS_PORT
VPS_PORT=${VPS_PORT:-22}
read -sp "DB_PASS: " DB_PASS
echo ""
read -sp "DB_ROOT_PASS: " DB_ROOT_PASS
echo ""

echo "Creating secrets..."
gh secret set DOCKER_USERNAME --body "$DOCKER_USERNAME" --repo "$REPO"
gh secret set DOCKER_PASSWORD --body "$DOCKER_PASSWORD" --repo "$REPO"
gh secret set VPS_HOST --body "$VPS_HOST" --repo "$REPO"
gh secret set VPS_USER --body "$VPS_USER" --repo "$REPO"
gh secret set VPS_SSH_KEY --body "$VPS_SSH_KEY" --repo "$REPO"
gh secret set VPS_PORT --body "$VPS_PORT" --repo "$REPO"
gh secret set JWT_SECRET --body "$JWT_SECRET" --repo "$REPO"
gh secret set DB_PASS --body "$DB_PASS" --repo "$REPO"
gh secret set DB_ROOT_PASS --body "$DB_ROOT_PASS" --repo "$REPO"

echo ""
echo "All secrets created for $REPO"
echo ""
echo "Next steps:"
echo "  1. Push code to GitHub:"
echo "     git remote add origin https://github.com/$REPO.git"
echo "     git push -u origin main"
echo "  2. The CI/CD pipeline will run automatically on push"
echo "  3. View pipeline status: https://github.com/$REPO/actions"
