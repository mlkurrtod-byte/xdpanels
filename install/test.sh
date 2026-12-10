#!/usr/bin/env bash
# XD Panel - instalasi TEST otomatis: panel + Wings di SATU VPS, tanpa pertanyaan apa pun.
#
#   bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/test.sh)
#
# Env opsional:
#   XD_TEST_SKIP_BOOTSTRAP=1  — lewati buat admin/location/node (pakai XD_NODE_ID=<id> node yang sudah ada)
#   XD_NODE_ID=1              — wajib bila SKIP_BOOTSTRAP=1
#
# Hasil (default):
#   - Panel  : http://IP_VPS        (tanpa SSL)
#   - Wings  : http://IP_VPS:8080   (SFTP 2022), node "Node-1" sudah dibuat & tersambung otomatis
#   - Allocation port 25565-25600 dan 30000-30050 di IP VPS
#   - Akun admin "admin" dengan password acak yang DITAMPILKAN SEKALI di akhir (tidak disimpan di file/log)
#
# Skrip GAGAL (exit 1) bila Wings health check tidak HTTP 200 setelah instal.
set -euo pipefail

RAW="${XD_RAW:-https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main}"
DIR="/var/www/xdpanel"

c_ok() { printf '\033[1;32m%s\033[0m\n' "$*"; }
c_info() { printf '\033[1;35m==>\033[0m %s\n' "$*"; }
c_err() { printf '\033[1;31m%s\033[0m\n' "$*" >&2; }

xd_node_daemon_token() {
    local id="$1"
    export XD_NODE_ID="$id"
    (cd "$DIR" && runuser -u www-data -- php -r \
        "require 'vendor/autoload.php'; \$a=require 'bootstrap/app.php'; \$a->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); echo Pterodactyl\\Models\\Node::findOrFail((int)getenv('XD_NODE_ID'))->getDecryptedKey();" \
        2>/dev/null)
}

write_wings_config_from_panel() {
    local node_id="$1"
    local cfg_raw cfg
    cfg_raw="$(cd "$DIR" && runuser -u www-data -- php artisan p:node:configuration "$node_id" --format=yaml 2>/dev/null || true)"
    cfg="$(awk 'f||/^debug:/{f=1; print}' <<<"$cfg_raw")"
    if ! grep -q '^uuid:' <<<"$cfg" || ! grep -q '^remote:' <<<"$cfg"; then
        c_err "Gagal membuat config Wings (p:node:configuration tidak valid)."; return 1
    fi
    cfg="$(sed "s|^remote:.*|remote: 'http://127.0.0.1'|" <<<"$cfg")"
    mkdir -p /etc/pterodactyl
    umask 077
    printf '%s\n' "$cfg" >/etc/pterodactyl/config.yml
    umask 022
    chmod 600 /etc/pterodactyl/config.yml
}

xd_wings_health_check() {
    local node_id="$1"
    local token code
    export XD_NODE_ID="$node_id"
    token="$(xd_node_daemon_token "$node_id")"
    [ -n "$token" ] || { c_err "Tidak bisa membaca daemon token node $node_id"; return 1; }

    if ! systemctl is-active --quiet wings; then
        c_err "wings.service tidak active."; journalctl -u wings -n 35 --no-pager >&2; return 1
    fi

    code="$(curl -s -o /tmp/xd-wings-health.json -w '%{http_code}' \
        -H "Authorization: Bearer $token" --max-time 12 \
        "http://127.0.0.1:8080/api/system" || echo 000)"
    if [ "$code" != "200" ]; then
        c_err "Health check Wings gagal (HTTP $code). Log terakhir:"
        journalctl -u wings -n 35 --no-pager >&2
        return 1
    fi
    c_ok "Wings health OK: $(tr -d '\n' </tmp/xd-wings-health.json | head -c 140)"
    return 0
}

[ "$(id -u)" -eq 0 ] || { c_err "Jalankan sebagai root (sudo -i)."; exit 1; }

PUBLIC_IP="$(curl -fsS4 --max-time 5 https://ifconfig.me 2>/dev/null || true)"
LOCAL_IP="$(ip -4 route get 1.1.1.1 2>/dev/null | awk '{for(i=1;i<=NF;i++) if($i=="src") print $(i+1)}' | head -n1)"
[ -n "$LOCAL_IP" ] || LOCAL_IP="$(hostname -I | awk '{print $1}')"
[[ "$PUBLIC_IP" =~ ^[0-9]+(\.[0-9]+){3}$ ]] || PUBLIC_IP="$LOCAL_IP"
c_ok "XD Panel TEST installer - IP publik ${PUBLIC_IP}, IP lokal ${LOCAL_IP}"

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
curl -fsSL -o "$TMP/panel.sh" "$RAW/install/panel.sh"
curl -fsSL -o "$TMP/wings.sh" "$RAW/install/wings.sh"
curl -fsSL -o "$TMP/xd-ports.sh" "$RAW/install/xd-ports.sh"

# ---------------------------------------------------------------- PANEL
XD_FQDN="$PUBLIC_IP" XD_SSL=n XD_TIMEZONE="${XD_TIMEZONE:-Asia/Jakarta}" XD_SKIP_ADMIN=1 XD_UPDATE=y \
    bash "$TMP/panel.sh"

ADMIN_NEW=0
if [ "${XD_TEST_SKIP_BOOTSTRAP:-0}" = "1" ]; then
    NODE_ID="${XD_NODE_ID:-}"
    [ -n "$NODE_ID" ] || { c_err "XD_TEST_SKIP_BOOTSTRAP=1 butuh XD_NODE_ID"; exit 1; }
    c_info "Bootstrap dilewati; memakai node id $NODE_ID"
else
    c_info "Membuat admin, location, node dan allocation"
    MEM_MB=$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)
    DISK_MB=$(df -Pm / | awk 'NR==2 {print int($4*0.9)}')
    XD_ADMIN_PASS="$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 20)"
    export XD_ADMIN_PASS XD_PUBLIC_IP="$PUBLIC_IP" XD_LOCAL_IP="$LOCAL_IP" XD_MEM="$MEM_MB" XD_DISK="$DISK_MB"

    PHP_CODE='<?php
chdir(getenv("XD_DIR"));
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!getenv("XD_PUBLIC_IP") || !getenv("XD_ADMIN_PASS")) { fwrite(STDERR, "Env XD_* tidak terbaca.\n"); exit(1); }
$ip = getenv("XD_PUBLIC_IP"); $lip = getenv("XD_LOCAL_IP");
if (!\Pterodactyl\Models\User::query()->where("username", "admin")->exists()) {
    app(\Pterodactyl\Services\Users\UserCreationService::class)->handle([
        "email" => "admin@xdpanel.local", "username" => "admin", "name_first" => "Admin",
        "name_last" => "XD", "password" => getenv("XD_ADMIN_PASS"), "root_admin" => true,
    ]);
    echo "XDADMIN=new" . PHP_EOL;
}
$loc = \Pterodactyl\Models\Location::query()->where("short", "local")->first()
    ?? app(\Pterodactyl\Services\Locations\LocationCreationService::class)->handle(["short" => "local", "long" => "VPS test"]);
$node = \Pterodactyl\Models\Node::query()->where("fqdn", $ip)->first();
if (!$node) {
    $node = app(\Pterodactyl\Services\Nodes\NodeCreationService::class)->handle([
        "name" => "Node-1", "description" => "Node test otomatis", "location_id" => $loc->id,
        "scheme" => "http", "fqdn" => $ip, "public" => true, "behind_proxy" => false,
        "maintenance_mode" => false, "memory" => (int) getenv("XD_MEM"), "memory_overallocate" => 0,
        "disk" => (int) getenv("XD_DISK"), "disk_overallocate" => 0, "upload_size" => 100,
        "daemonListen" => 8080, "daemonSFTP" => 2022, "daemonBase" => "/var/lib/pterodactyl/volumes",
    ]);
    app(\Pterodactyl\Services\Allocations\AssignmentService::class)->handle($node, [
        "allocation_ip" => $lip, "allocation_alias" => $lip === $ip ? null : $ip,
        "allocation_ports" => ["25565-25600", "30000-30050"],
    ]);
}
echo "XDNODE=" . $node->id . PHP_EOL;
if (class_exists(\Pterodactyl\XDPanel\Shop\Models\ShopSettings::class)) {
    $egg = \Pterodactyl\Models\Egg::query()->where("name", "NodeJS")->orderBy("id")->first();
    if ($egg) {
        $s = \Pterodactyl\XDPanel\Shop\Models\ShopSettings::instance();
        $s->shop_enabled = true;
        $s->default_egg_id = $egg->id;
        $s->default_location_id = $loc->id;
        $s->default_node_id = $node->id;
        $s->save();
        \Pterodactyl\XDPanel\Shop\Models\ShopSettings::flushCache();
        echo "XDSHOP=1" . PHP_EOL;
    }
}
'
    SETUP_PHP="$(mktemp /tmp/xd-setup-XXXXXX.php)"
    printf '%s' "$PHP_CODE" >"$SETUP_PHP"
    chmod 644 "$SETUP_PHP"
    OUT="$(cd "$DIR" && XD_DIR="$DIR" runuser -u www-data -- php "$SETUP_PHP" 2>&1)" || true
    rm -f "$SETUP_PHP"
    if [ -f "$DIR/install/xd-shop-defaults.php" ]; then
        runuser -u www-data -- php "$DIR/install/xd-shop-defaults.php" 2>/dev/null || true
    fi
    NODE_ID="$(grep -o 'XDNODE=[0-9]*' <<<"$OUT" | cut -d= -f2 || true)"
    if [ -z "$NODE_ID" ]; then
        c_err "Gagal membuat node. Output:"; echo "$OUT" | grep -v "$XD_ADMIN_PASS" >&2; exit 1
    fi
    grep -q 'XDADMIN=new' <<<"$OUT" && ADMIN_NEW=1
fi

# ---------------------------------------------------------------- WINGS (selalu sinkron config dari panel)
c_info "Menulis ulang /etc/pterodactyl/config.yml dari node $NODE_ID"
write_wings_config_from_panel "$NODE_ID"

if [ "$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 http://127.0.0.1/api/remote/servers || true)" = "000" ]; then
    c_err "Panel tidak menjawab di http://127.0.0.1 (cek: systemctl status nginx php8.3-fpm)."
    exit 1
fi

XD_NODE_FQDN="" XD_DOMAINS=n XD_WINGS_CONFIGURE=0 XD_RESTART_WINGS=y XD_OPEN_ALLOC_PORTS=1 \
    bash "$TMP/wings.sh"

xd_wings_health_check "$NODE_ID" || exit 1

# ---------------------------------------------------------------- HASIL
echo
c_ok "=============== XD Panel TEST siap ==============="
echo "  Panel : http://${PUBLIC_IP}"
echo "  Wings : http://${PUBLIC_IP}:8080  (node id ${NODE_ID}, SFTP port 2022)"
if [ "$ADMIN_NEW" = "1" ]; then
    echo "  Login : admin  /  ${XD_ADMIN_PASS}"
    echo "  (password hanya tampil sekali ini - ganti setelah login)"
else
    echo "  Login : akun admin yang sudah ada (tidak diubah)"
fi
echo "  Admin → Nodes: hati hijau jika port 8080 terbuka dari browser Anda (firewall provider)."
unset XD_ADMIN_PASS