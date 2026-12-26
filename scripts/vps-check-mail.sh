#!/usr/bin/env bash
# Diagnostic script for Mailcow & Novixa WorkOS email delivery & Gmail Spam audit on the Contabo VPS.
# Run on the VPS as root: bash scripts/vps-check-mail.sh
set -euo pipefail

DOMAIN="${1:-novixa.dev}"
MAIL_HOST="mail.${DOMAIN}"

echo "=== 1. Disk & Memory ==="
df -h / /var/lib/docker
free -h

echo ""
echo "=== 2. Mailcow Containers Status ==="
docker ps --format "table {{.Names}}\t{{.Status}}" | grep -E "mailcow|postfix|dovecot|rspamd|unbound|sogo" || echo "No mailcow containers found"

echo ""
echo "=== 3. Postfix IPv4/IPv6 & Delivery Protocol Check (CRITICAL FOR GMAIL SPAM) ==="
POSTFIX_CTR="$(docker ps --format '{{.Names}}' | grep postfix-mailcow | head -n1 || true)"
if [ -n "$POSTFIX_CTR" ]; then
  echo -n "Postfix inet_protocols: "
  docker exec "$POSTFIX_CTR" postconf -h inet_protocols || true
  echo -n "Postfix smtp_address_preference: "
  docker exec "$POSTFIX_CTR" postconf -h smtp_address_preference || true
  echo -n "Postfix myhostname: "
  docker exec "$POSTFIX_CTR" postconf -h myhostname || true

  echo ""
  echo "=== 4. Recent Gmail Deliveries (check IPv4 vs IPv6 & TLS) ==="
  docker logs --tail=200 "$POSTFIX_CTR" 2>&1 | grep -i "gmail" | tail -n 20 || echo "No recent Gmail deliveries in last 200 lines"

  echo ""
  echo "=== 5. Postfix Mail Queue ==="
  docker exec "$POSTFIX_CTR" postqueue -p | tail -n 30

  echo ""
  echo "=== 6. Recent Postfix Errors (last 40 lines) ==="
  docker logs --tail=40 "$POSTFIX_CTR" 2>&1 | grep -iE "error|warn|reject|timeout|refused|blocked|relay|auth" || echo "No obvious errors in last 40 lines"
else
  echo "postfix-mailcow container is NOT running!"
fi

echo ""
echo "=== 7. Rspamd DKIM Signing Check ==="
RSPAMD_CTR="$(docker ps --format '{{.Names}}' | grep rspamd-mailcow | head -n1 || true)"
if [ -n "$RSPAMD_CTR" ]; then
  docker logs --tail=100 "$RSPAMD_CTR" 2>&1 | grep -iE "dkim|sign|${DOMAIN}" | tail -n 15 || echo "No recent DKIM log entries"
else
  echo "rspamd-mailcow container is NOT running!"
fi

echo ""
echo "=== 8. DNS Deliverability Records (${DOMAIN}) ==="
echo -n "A (${MAIL_HOST}):      "; dig +short @1.1.1.1 A "$MAIL_HOST" | tr '\n' ' '; echo ""
echo -n "AAAA (${MAIL_HOST}):   "; dig +short @1.1.1.1 AAAA "$MAIL_HOST" | tr '\n' ' '; echo ""
IPV4="$(dig +short @1.1.1.1 A "$MAIL_HOST" | head -n1)"
if [ -n "$IPV4" ]; then
  echo -n "PTR (${IPV4}): "; dig +short @1.1.1.1 -x "$IPV4" | tr '\n' ' '; echo ""
fi
echo -n "SPF:                   "; dig +short @1.1.1.1 TXT "$DOMAIN" | grep -i spf || echo "(missing!)"
echo -n "DMARC:                 "; dig +short @1.1.1.1 TXT "_dmarc.${DOMAIN}" || echo "(missing!)"
echo -n "DKIM (dkim._domainkey):"; dig +short @1.1.1.1 TXT "dkim._domainkey.${DOMAIN}" | head -c 90; echo "..."

echo ""
echo "=== 9. Outbound Port 25 Connectivity Test (Gmail MX) ==="
timeout 5 bash -c 'cat < /dev/null > /dev/tcp/gmail-smtp-in.l.google.com/25' \
  && echo "OK: Port 25 outbound is OPEN" \
  || echo "BLOCKED/TIMEOUT: Port 25 outbound is blocked (check Contabo firewall / IP block / UFW)"

echo ""
echo "=== 10. Novixa WorkOS .env Mail Settings (redacted) ==="
WORKOS_ENV="/opt/novixa-work-os/.env"
if [ -f "$WORKOS_ENV" ]; then
  grep -E "^(MAIL_|FRONTEND_|APP_URL=)" "$WORKOS_ENV" | sed -E 's/(MAIL_PASSWORD=).*/\1***REDACTED***/'
else
  echo "$WORKOS_ENV not found"
fi
