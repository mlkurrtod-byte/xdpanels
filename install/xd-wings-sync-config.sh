#!/usr/bin/env bash
# Regenerate Wings config from panel node, keep remote=127.0.0.1 for same-VPS, preserve allowed_origins.
# Usage: NODE_ID=1 DIR=/var/www/xdpanel bash install/xd-wings-sync-config.sh
set -euo pipefail

DIR="${DIR:-/var/www/xdpanel}"
NODE_ID="${NODE_ID:-1}"
REMOTE_PANEL="${XD_WINGS_PANEL_REMOTE:-http://127.0.0.1}"

[ -d "$DIR" ] || { echo "Panel dir not found: $DIR"; exit 1; }

cfg_raw="$(cd "$DIR" && runuser -u www-data -- php artisan p:node:configuration "$NODE_ID" --format=yaml 2>/dev/null || true)"
cfg="$(awk 'f||/^debug:/{f=1; print}' <<<"$cfg_raw")"
if ! grep -q '^uuid:' <<<"$cfg"; then
    echo "Invalid node configuration for id $NODE_ID"
    exit 1
fi

cfg="$(sed "s|^remote:.*|remote: '${REMOTE_PANEL}'|" <<<"$cfg")"

APP_ORIGIN="$(grep -m1 '^APP_URL=' "$DIR/.env" 2>/dev/null | cut -d= -f2- | tr -d '"' | tr -d "'")"
APP_ORIGIN="${APP_ORIGIN%/}"
if [ -n "$APP_ORIGIN" ] && ! grep -qF "$APP_ORIGIN" <<<"$cfg"; then
    if grep -q '^allowed_origins:' <<<"$cfg"; then
        cfg="$(sed "s|^allowed_origins:.*|allowed_origins:\n  - ${APP_ORIGIN}|" <<<"$cfg")"
    else
        cfg="${cfg}"$'\n'"allowed_origins:"$'\n'"  - ${APP_ORIGIN}"
    fi
fi

mkdir -p /etc/pterodactyl
umask 077
printf '%s\n' "$cfg" >/etc/pterodactyl/config.yml
umask 022
chmod 600 /etc/pterodactyl/config.yml
systemctl restart wings 2>/dev/null || true
echo "Wings config synced (node $NODE_ID, remote=$REMOTE_PANEL)."
grep -E '^remote:|^allowed_origins:|^- ' /etc/pterodactyl/config.yml | head -8 || true