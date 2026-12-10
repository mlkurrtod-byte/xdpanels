#!/usr/bin/env bash
# Regenerate Wings config from panel node, keep remote=127.0.0.1 for same-VPS, preserve allowed_origins.
# Usage: NODE_ID=1 DIR=/var/www/xdpanel bash install/xd-wings-sync-config.sh
set -euo pipefail

DIR="${DIR:-/var/www/xdpanel}"
NODE_ID="${NODE_ID:-1}"
REMOTE_PANEL="${XD_WINGS_PANEL_REMOTE:-http://127.0.0.1}"

[ -d "$DIR" ] || { echo "Panel dir not found: $DIR"; exit 1; }

if [ ! -f "$DIR/install/xd-wings-write-config.php" ]; then
    echo "Missing install/xd-wings-write-config.php"
    exit 1
fi

cfg="$(cd "$DIR" && XD_WINGS_PANEL_REMOTE="$REMOTE_PANEL" NODE_ID="$NODE_ID" runuser -u www-data -- php install/xd-wings-write-config.php "$NODE_ID" 2>/dev/null || true)"
if ! grep -q '^uuid:' <<<"$cfg"; then
    echo "Invalid node configuration for id $NODE_ID"
    exit 1
fi

mkdir -p /etc/pterodactyl
umask 077
printf '%s\n' "$cfg" >/etc/pterodactyl/config.yml
umask 022
chmod 600 /etc/pterodactyl/config.yml
systemctl restart wings 2>/dev/null || true
echo "Wings config synced (node $NODE_ID, remote=$REMOTE_PANEL)."
grep -E '^remote:|^allowed_origins:|^- ' /etc/pterodactyl/config.yml | head -8 || true