#!/usr/bin/env bash
# XD Panel - pasang Caddy + agen sinkron custom domain di node Wings (Debian/Ubuntu).
#
#   sudo bash install.sh
#
# Syarat: Wings sudah terpasang (/etc/pterodactyl/config.yml ada), port 80 & 443 node bebas
# (tidak dipakai nginx/apache lain), domain user diarahkan ke IP publik node ini.
set -euo pipefail

[ "$(id -u)" -eq 0 ] || { echo "Run as root (sudo)."; exit 1; }
[ -f /etc/pterodactyl/config.yml ] || { echo "Wings config not found at /etc/pterodactyl/config.yml"; exit 1; }

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if ss -ltnp 2>/dev/null | grep -E ':(80|443)\s' | grep -vq caddy; then
    echo "Port 80/443 is already used by another program (e.g. nginx). Caddy needs them for custom domains."
    exit 1
fi

echo "==> Installing Caddy (official repository) and jq"
apt-get update -qq
apt-get install -y -qq debian-keyring debian-archive-keyring apt-transport-https curl gnupg jq
if ! command -v caddy >/dev/null; then
    curl -1sLf 'https://dl.cloudsmith.io/public/caddy/stable/gpg.key' | gpg --dearmor -o /usr/share/keyrings/caddy-stable-archive-keyring.gpg
    curl -1sLf 'https://dl.cloudsmith.io/public/caddy/stable/debian.deb.txt' > /etc/apt/sources.list.d/caddy-stable.list
    apt-get update -qq
    apt-get install -y -qq caddy
fi

echo "==> Configuring Caddy"
mkdir -p /etc/caddy/xdpanel
touch /etc/caddy/xdpanel/domains.caddy
if ! grep -q 'import /etc/caddy/xdpanel/\*.caddy' /etc/caddy/Caddyfile 2>/dev/null; then
    [ -f /etc/caddy/Caddyfile ] && cp /etc/caddy/Caddyfile /etc/caddy/Caddyfile.before-xdpanel
    ACME_EMAIL="${XD_ACME_EMAIL:-}"
    if [ -z "$ACME_EMAIL" ]; then
        read -r -p "Email for Let's Encrypt notices (optional, press Enter to skip): " ACME_EMAIL </dev/tty || true
    fi
    {
        echo "# Managed by XD Panel custom domains."
        echo "{"
        [ -n "${ACME_EMAIL:-}" ] && echo "    email ${ACME_EMAIL}"
        echo "}"
        echo ""
        echo "import /etc/caddy/xdpanel/*.caddy"
    } > /etc/caddy/Caddyfile
fi
systemctl enable --now caddy
caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile
systemctl reload caddy

echo "==> Installing sync agent"
install -m 0755 "$DIR/xdpanel-domain-sync.sh" /usr/local/bin/xdpanel-domain-sync

cat > /etc/systemd/system/xdpanel-domain-sync.service <<'EOF'
[Unit]
Description=XD Panel custom domain sync (Caddy)
After=network-online.target caddy.service
Wants=network-online.target

[Service]
Type=oneshot
ExecStart=/usr/local/bin/xdpanel-domain-sync
EOF

cat > /etc/systemd/system/xdpanel-domain-sync.timer <<'EOF'
[Unit]
Description=Run XD Panel custom domain sync every minute

[Timer]
OnBootSec=30s
OnUnitActiveSec=60s
AccuracySec=5s

[Install]
WantedBy=timers.target
EOF

systemctl daemon-reload
systemctl enable --now xdpanel-domain-sync.timer
/usr/local/bin/xdpanel-domain-sync || true

echo ""
echo "Done. Check with:  systemctl list-timers xdpanel-domain-sync.timer"
echo "                   journalctl -u xdpanel-domain-sync -n 20"
