#!/usr/bin/env bash
# XD Panel - UNINSTALL TOTAL: panel, Wings, agen custom domain, dan semua paket yang dipasang installer.
#
#   bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/uninstall.sh)
#
# Yang dihapus:
#   - Panel /var/www/xdpanel, database "panel" + user DB, queue worker, cron, vhost nginx
#   - Wings, /etc/pterodactyl, SEMUA data server (/var/lib/pterodactyl), container & network Pterodactyl
#   - Agen custom domain (Caddy + timer sync)
#   - Paket: PHP 8.3, MariaDB, Nginx, Redis, Node.js/Yarn, Composer, Certbot, Docker, Caddy
#   - Sertifikat Let's Encrypt, swap 2 GB buatan installer
# PERINGATAN: website/database/container LAIN di VPS ini yang memakai paket di atas ikut hilang.
#
# Tanpa konfirmasi: XD_YES=1 bash <(curl ...)
set -uo pipefail

c_ok() { printf '\033[1;32m%s\033[0m\n' "$*"; }
c_info() { printf '\033[1;35m==>\033[0m %s\n' "$*"; }
c_err() { printf '\033[1;31m%s\033[0m\n' "$*" >&2; }

[ "$(id -u)" -eq 0 ] || { c_err "Jalankan sebagai root (sudo -i)."; exit 1; }

if [ "${XD_YES:-0}" != "1" ]; then
    c_err "Ini akan MENGHAPUS TOTAL XD Panel, Wings, semua server game & database di VPS ini."
    read -r -p "Ketik HAPUS untuk lanjut: " CONFIRM </dev/tty || true
    [ "${CONFIRM:-}" = "HAPUS" ] || { echo "Dibatalkan."; exit 0; }
fi
export DEBIAN_FRONTEND=noninteractive

# ---------------------------------------------------------------- LAYANAN
c_info "Menghentikan layanan"
for s in xdpanel-queue.service wings.service xdpanel-domain-sync.timer xdpanel-domain-sync.service caddy.service; do
    systemctl disable --now "$s" >/dev/null 2>&1 || true
done
rm -f /etc/systemd/system/xdpanel-queue.service /etc/systemd/system/wings.service \
    /etc/systemd/system/xdpanel-domain-sync.service /etc/systemd/system/xdpanel-domain-sync.timer
systemctl daemon-reload
crontab -u www-data -r 2>/dev/null || true

# ---------------------------------------------------------------- WINGS + DOCKER
if command -v docker >/dev/null; then
    c_info "Menghapus container Pterodactyl"
    ids="$(docker ps -aq --filter label=Service=Pterodactyl 2>/dev/null)"
    [ -n "$ids" ] && docker rm -f $ids >/dev/null 2>&1
    docker network rm pterodactyl_nw >/dev/null 2>&1 || true
    systemctl disable --now docker.service docker.socket containerd.service >/dev/null 2>&1 || true
fi
rm -rf /usr/local/bin/wings /etc/pterodactyl /var/lib/pterodactyl /var/log/pterodactyl /var/run/wings /tmp/pterodactyl

# ---------------------------------------------------------------- PANEL + DATABASE
c_info "Menghapus panel dan database"
if command -v mysql >/dev/null; then
    mysql -u root -e "DROP DATABASE IF EXISTS panel; DROP USER IF EXISTS 'xdpanel'@'127.0.0.1'; FLUSH PRIVILEGES;" 2>/dev/null || true
fi
rm -rf /var/www/xdpanel /etc/nginx/sites-enabled/xdpanel.conf /etc/nginx/sites-available/xdpanel.conf
rm -f /usr/local/bin/xdpanel-domain-sync

# ---------------------------------------------------------------- PAKET
c_info "Menghapus paket (beberapa menit)"
PKGS=()
for p in 'php8.3*' 'mariadb-*' 'mysql-common' nginx nginx-common nginx-core redis-server redis-tools nodejs \
    certbot python3-certbot-nginx caddy docker-ce docker-ce-cli containerd.io docker-buildx-plugin \
    docker-compose-plugin docker-ce-rootless-extras; do
    dpkg -l "$p" 2>/dev/null | grep -q '^ii' && PKGS+=("$p")
done
[ "${#PKGS[@]}" -gt 0 ] && apt-get purge -y -qq "${PKGS[@]}"

rm -rf /var/lib/mysql /etc/mysql /etc/nginx /etc/php /etc/redis /var/lib/redis /etc/letsencrypt /var/lib/letsencrypt \
    /etc/caddy /var/lib/caddy /var/lib/docker /var/lib/containerd /etc/docker \
    /usr/local/bin/composer /usr/lib/node_modules /usr/bin/yarn /usr/bin/yarnpkg
rm -f /etc/apt/sources.list.d/nodesource.list /etc/apt/keyrings/nodesource.gpg /usr/share/keyrings/nodesource.gpg \
    /etc/apt/sources.list.d/*ondrej* /etc/apt/sources.list.d/sury-php.list /usr/share/keyrings/sury-php.gpg \
    /etc/apt/sources.list.d/docker.list /etc/apt/keyrings/docker.asc /etc/apt/keyrings/docker.gpg \
    /etc/apt/sources.list.d/caddy-stable.list /usr/share/keyrings/caddy-stable-archive-keyring.gpg

# ---------------------------------------------------------------- SWAP
if grep -q '^/swapfile' /etc/fstab 2>/dev/null; then
    c_info "Menghapus swap 2 GB"
    swapoff /swapfile 2>/dev/null || true
    rm -f /swapfile
    sed -i '\|^/swapfile|d' /etc/fstab
fi

apt-get autoremove -y -qq >/dev/null 2>&1 || true
apt-get update -qq >/dev/null 2>&1 || true

echo
c_ok "Selesai. XD Panel + Wings sudah dihapus total dari VPS ini."
echo "Install ulang (test): bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/test.sh)"
