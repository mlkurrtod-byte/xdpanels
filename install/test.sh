#!/usr/bin/env bash
# XD Panel - instalasi TEST otomatis: panel + Wings di SATU VPS, tanpa pertanyaan apa pun.
#
#   bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/test.sh)
#
# Hasil:
#   - Panel  : http://IP_VPS        (tanpa SSL)
#   - Wings  : http://IP_VPS:8080   (SFTP 2022), node "Node-1" sudah dibuat & tersambung otomatis
#   - Allocation port 25565-25600 dan 30000-30050 di IP VPS
#   - Akun admin "admin" dengan password acak yang DITAMPILKAN SEKALI di akhir (tidak disimpan di file/log)
#
# Hanya untuk uji coba. Untuk produksi pakai install/panel.sh dan install/wings.sh (dengan domain + SSL).
# Hapus semuanya: bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/uninstall.sh)
set -euo pipefail

RAW="${XD_RAW:-https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main}"
DIR="/var/www/xdpanel"

c_ok() { printf '\033[1;32m%s\033[0m\n' "$*"; }
c_info() { printf '\033[1;35m==>\033[0m %s\n' "$*"; }
c_err() { printf '\033[1;31m%s\033[0m\n' "$*" >&2; }

[ "$(id -u)" -eq 0 ] || { c_err "Jalankan sebagai root (sudo -i)."; exit 1; }

# IP publik (untuk browser) dan IP di network interface (untuk bind port server game).
PUBLIC_IP="$(curl -fsS4 --max-time 5 https://ifconfig.me 2>/dev/null || true)"
LOCAL_IP="$(ip -4 route get 1.1.1.1 2>/dev/null | awk '{for(i=1;i<=NF;i++) if($i=="src") print $(i+1)}' | head -n1)"
[ -n "$LOCAL_IP" ] || LOCAL_IP="$(hostname -I | awk '{print $1}')"
[[ "$PUBLIC_IP" =~ ^[0-9]+(\.[0-9]+){3}$ ]] || PUBLIC_IP="$LOCAL_IP"
c_ok "XD Panel TEST installer - IP publik ${PUBLIC_IP}, IP lokal ${LOCAL_IP}"

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
curl -fsSL -o "$TMP/panel.sh" "$RAW/install/panel.sh"
curl -fsSL -o "$TMP/wings.sh" "$RAW/install/wings.sh"

# ---------------------------------------------------------------- PANEL
XD_FQDN="$PUBLIC_IP" XD_SSL=n XD_TIMEZONE="${XD_TIMEZONE:-Asia/Jakarta}" XD_SKIP_ADMIN=1 XD_UPDATE=y \
    bash "$TMP/panel.sh"

# ---------------------------------------------------------------- ADMIN + LOCATION + NODE
c_info "Membuat admin, location, node dan allocation"
MEM_MB=$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)
DISK_MB=$(df -Pm / | awk 'NR==2 {print int($4*0.9)}')
XD_ADMIN_PASS="$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 20)"
export XD_ADMIN_PASS XD_PUBLIC_IP="$PUBLIC_IP" XD_LOCAL_IP="$LOCAL_IP" XD_MEM="$MEM_MB" XD_DISK="$DISK_MB"

PHP_CODE='<?php
// Boot Laravel tanpa tinker (psysh butuh folder config yang tidak bisa ditulis www-data).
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
'
SETUP_PHP="$(mktemp /tmp/xd-setup-XXXXXX.php)"
printf '%s' "$PHP_CODE" >"$SETUP_PHP"
chmod 644 "$SETUP_PHP"
OUT="$(cd "$DIR" && XD_DIR="$DIR" runuser -u www-data -- php "$SETUP_PHP" 2>&1)" || true
rm -f "$SETUP_PHP"
NODE_ID="$(grep -o 'XDNODE=[0-9]*' <<<"$OUT" | cut -d= -f2 || true)"
if [ -z "$NODE_ID" ]; then
    c_err "Gagal membuat node. Output:"; echo "$OUT" | grep -v "$XD_ADMIN_PASS" >&2; exit 1
fi
ADMIN_NEW=0; grep -q 'XDADMIN=new' <<<"$OUT" && ADMIN_NEW=1

# ---------------------------------------------------------------- WINGS
mkdir -p /etc/pterodactyl
CFG_RAW="$(cd "$DIR" && runuser -u www-data -- php artisan p:node:configuration "$NODE_ID" --format=yaml 2>/dev/null || true)"
# Ambil YAML mulai baris "debug:" saja (buang peringatan PHP/teks lain yang bisa merusak config).
CFG="$(awk 'f||/^debug:/{f=1; print}' <<<"$CFG_RAW")"
if ! grep -q '^uuid:' <<<"$CFG" || ! grep -q '^remote:' <<<"$CFG"; then
    c_err "Gagal membuat config Wings (output p:node:configuration tidak valid)."; exit 1
fi
# Panel & Wings satu VPS: Wings menghubungi panel lewat 127.0.0.1. Banyak VPS tidak bisa
# mengakses IP publiknya sendiri (NAT/hairpin), dan itu membuat Wings mati saat start.
CFG="$(sed "s|^remote:.*|remote: 'http://127.0.0.1'|" <<<"$CFG")"
umask 077
printf '%s\n' "$CFG" >/etc/pterodactyl/config.yml
umask 022
chmod 600 /etc/pterodactyl/config.yml
unset CFG CFG_RAW
if [ "$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 http://127.0.0.1/api/remote/servers || true)" = "000" ]; then
    c_err "Panel tidak menjawab di http://127.0.0.1 (cek: systemctl status nginx php8.3-fpm)."
fi
XD_NODE_FQDN="" XD_DOMAINS=n bash "$TMP/wings.sh"

if command -v ufw >/dev/null && ufw status | grep -q "Status: active"; then
    for p in 80/tcp 8080/tcp 2022/tcp 25565:25600/tcp 25565:25600/udp 30000:30050/tcp 30000:30050/udp; do
        ufw allow "$p" >/dev/null
    done
fi

# ---------------------------------------------------------------- HASIL
echo
c_ok "=============== XD Panel TEST siap ==============="
echo "  Panel : http://${PUBLIC_IP}"
echo "  Wings : http://${PUBLIC_IP}:8080  (node \"Node-1\", SFTP port 2022)"
if [ "$ADMIN_NEW" = "1" ]; then
    echo "  Login : admin  /  ${XD_ADMIN_PASS}"
    echo "  (password hanya tampil sekali ini, tidak disimpan di mana pun - ganti setelah login)"
else
    echo "  Login : akun admin yang sudah ada (tidak diubah)"
fi
echo "  Status Wings : $(systemctl is-active wings)  (cek: journalctl -u wings -n 50)"
echo "  Buka port di firewall provider: 80, 8080, 2022, 25565-25600, 30000-30050"
unset XD_ADMIN_PASS
