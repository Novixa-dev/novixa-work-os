#!/usr/bin/env bash
# Diagnostic script for Mailcow & Novixa WorkOS email delivery on the Contabo VPS.
# Run on the VPS as root: bash scripts/vps-check-mail.sh
set -euo pipefail

echo "=== 1. Disk & Memory ==="
df -h / /var/lib/docker
free -h

echo ""
echo "=== 2. Mailcow Containers Status ==="
docker ps --format "table {{.Names}}\t{{.Status}}" | grep -E "mailcow|postfix|dovecot|rspamd|unbound|sogo" || echo "No mailcow containers found"

echo ""
echo "=== 3. Postfix Mail Queue ==="
POSTFIX_CTR="$(docker ps --format '{{.Names}}' | grep postfix-mailcow | head -n1 || true)"
if [ -n "$POSTFIX_CTR" ]; then
  docker exec "$POSTFIX_CTR" postqueue -p | tail -n 30
  echo ""
  echo "=== 4. Recent Postfix Errors (last 40 lines) ==="
  docker logs --tail=40 "$POSTFIX_CTR" 2>&1 | grep -iE "error|warn|reject|timeout|refused|blocked|relay|auth" || echo "No obvious errors in last 40 lines"
else
  echo "postfix-mailcow container is NOT running!"
fi

echo ""
echo "=== 5. Outbound Port 25 Connectivity Test (Gmail MX) ==="
timeout 5 bash -c 'cat < /dev/null > /dev/tcp/gmail-smtp-in.l.google.com/25' \
  && echo "OK: Port 25 outbound is OPEN" \
  || echo "BLOCKED/TIMEOUT: Port 25 outbound is blocked (check Contabo firewall / IP block / UFW)"

echo ""
echo "=== 6. Novixa WorkOS .env Mail Settings (redacted) ==="
WORKOS_ENV="/opt/novixa-work-os/.env"
if [ -f "$WORKOS_ENV" ]; then
  grep -E "^(MAIL_|FRONTEND_)" "$WORKOS_ENV" | sed -E 's/(MAIL_PASSWORD=).*/\1***REDACTED***/'
else
  echo "$WORKOS_ENV not found"
fi
