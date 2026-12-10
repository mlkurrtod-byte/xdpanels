#!/usr/bin/env bash
# XD Panel - installer panel (tanpa Wings) untuk Ubuntu 22.04 / 24.04 dan Debian 12.
#
#   bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/panel.sh)
#
# Memasang: PHP 8.3 + Nginx + MariaDB + Redis + Composer + Node 22, panel di /var/www/xdpanel,
# queue worker (systemd), cron, dan SSL Let's Encrypt (opsional).
# Kalau panel sudah terpasang, skrip ini menawarkan UPDATE (git pull, composer, migrate, build).
#
# Non-interaktif (opsional): XD_FQDN, XD_SSL=y|n, XD_LE_EMAIL, XD_TIMEZONE, XD_BRANCH,
# XD_UPDATE=y|n (jawaban otomatis untuk update), XD_SKIP_ADMIN=1 (lewati pembuatan admin; dipakai test.sh),
# XD_SKIP_FIREWALL=1 (lewati aturan UFW panel/Wings).
# Password admin TIDAK pernah dibaca lewat env/argumen; diketik langsung di prompt tersembunyi.
set -euo pipefail

XD_RAW="${XD_RAW:-https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main}"
REPO="${XD_REPO:-https://github.com/mlkurrtod-byte/xdpanels.git}"
BRANCH="${XD_BRANCH:-main}"
DIR="/var/www/xdpanel"
PHP_VER="8.3"

c_ok() { printf '\033[1;32m%s\033[0m\n' "$*"; }
c_info() { printf '\033[1;35m==>\033[0m %s\n' "$*"; }
c_err() { printf '\033[1;31m%s\033[0m\n' "$*" >&2; }
ask() { # ask VAR "Pertanyaan" "default"
    local __var="$1" __q="$2" __def="${3:-}" __ans
    if [ -n "${!__var+x}" ]; then return; fi # sudah di-set lewat env (boleh kosong) = tidak ditanya
    read -r -p "$__q${__def:+ [$__def]}: " __ans </dev/tty || true
    printf -v "$__var" '%s' "${__ans:-$__def}"
}
artisan() { (cd "$DIR" && runuser -u www-data -- php artisan "$@"); }

XD_PORTS_FILE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/xd-ports.sh"
if [ ! -f "$XD_PORTS_FILE" ]; then
    XD_PORTS_FILE="$(mktemp)"
    curl -fsSL -o "$XD_PORTS_FILE" "$XD_RAW/install/xd-ports.sh"
fi
# shellcheck source=xd-ports.sh
source "$XD_PORTS_FILE"

[ "$(id -u)" -eq 0 ] || { c_err "Jalankan sebagai root (sudo -i)."; exit 1; }
. /etc/os-release
case "${ID}:${VERSION_ID}" in
    ubuntu:22.04 | ubuntu:24.04 | debian:12) ;;
    *) c_err "OS ${PRETTY_NAME} belum didukung. Pakai Ubuntu 22.04/24.04 atau Debian 12."; exit 1 ;;
esac

# ---------------------------------------------------------------- UPDATE
ensure_swap() { # build webpack butuh RAM; VPS kecil diberi swap 2 GB
    local mem swap
    mem=$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)
    swap=$(awk '/SwapTotal/ {print int($2/1024)}' /proc/meminfo)
    if [ "$mem" -lt 2500 ] && [ "$swap" -lt 1024 ] && [ ! -f /swapfile ]; then
        c_info "RAM ${mem} MB, membuat swap 2 GB untuk build"
        fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile >/dev/null && swapon /swapfile
        grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >>/etc/fstab
    fi
}

build_frontend() {
    ensure_swap
    c_info "Build tampilan (React) - butuh RAM ~2 GB, beberapa menit"
    (cd "$DIR" && yarn install --frozen-lockfile --network-timeout 600000 --silent && yarn build:production)
}

if [ -f "$DIR/artisan" ] && [ ! -f "$DIR/storage/.xd-installed" ]; then
    # Instalasi sebelumnya gagal di tengah jalan: hapus folder lalu pasang ulang dari awal.
    c_info "Ditemukan instalasi yang belum selesai di $DIR, dihapus lalu dipasang ulang"
    rm -rf "$DIR"
fi

if [ -f "$DIR/artisan" ]; then
    MODE="${XD_UPDATE:-}"
    [ -n "$MODE" ] || unset MODE
    ask MODE "Panel sudah terpasang di $DIR. Update sekarang? (y/n)" "y"
    [ "$MODE" = "y" ] || exit 0
    c_info "Update XD Panel"
    artisan down || true
    # Kalau update gagal di tengah, panel jangan tertinggal dalam mode maintenance (Wings ikut gagal).
    trap 'artisan up >/dev/null 2>&1 || true' EXIT
    git -c safe.directory="$DIR" -C "$DIR" pull --ff-only
    (cd "$DIR" && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction)
    build_frontend
    chown -R www-data:www-data "$DIR"
    artisan migrate --seed --force
    artisan view:clear
    artisan config:clear
    artisan queue:restart
    artisan up
    c_ok "Update selesai."
    exit 0
fi

# ---------------------------------------------------------------- PERTANYAAN
echo
c_ok "XD Panel installer"
ask XD_FQDN "Domain panel (mis. panel.domainmu.com) atau IP VPS" "$(curl -fsS4 --max-time 5 https://ifconfig.me 2>/dev/null || hostname -I | awk '{print $1}')"
IS_IP=0
[[ "$XD_FQDN" =~ ^[0-9.]+$ ]] && IS_IP=1
if [ "$IS_IP" -eq 0 ]; then
    ask XD_SSL "Pasang SSL Let's Encrypt? Domain harus sudah mengarah ke IP VPS ini (y/n)" "y"
    [ "$XD_SSL" = "y" ] && ask XD_LE_EMAIL "Email untuk Let's Encrypt" ""
else
    XD_SSL="n"
fi
ask XD_TIMEZONE "Zona waktu" "Asia/Jakarta"
SCHEME="http"; [ "${XD_SSL}" = "y" ] && SCHEME="https"

# ---------------------------------------------------------------- PAKET
export DEBIAN_FRONTEND=noninteractive
c_info "Memasang paket sistem"
apt-get update -qq
apt-get install -y -qq ca-certificates curl gnupg lsb-release software-properties-common apt-transport-https git unzip tar cron
if [ "$ID" = "ubuntu" ] && [ "$VERSION_ID" = "22.04" ]; then
    LC_ALL=C.UTF-8 add-apt-repository -y ppa:ondrej/php
elif [ "$ID" = "debian" ]; then
    curl -fsSL https://packages.sury.org/php/apt.gpg | gpg --dearmor -o /usr/share/keyrings/sury-php.gpg
    echo "deb [signed-by=/usr/share/keyrings/sury-php.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" >/etc/apt/sources.list.d/sury-php.list
fi
apt-get update -qq
apt-get install -y -qq "php${PHP_VER}"-{cli,common,gd,mysql,mbstring,bcmath,xml,fpm,curl,zip,intl} \
    mariadb-server nginx redis-server
systemctl enable --now mariadb redis-server nginx "php${PHP_VER}-fpm"

if ! command -v composer >/dev/null; then
    c_info "Memasang Composer"
    curl -fsSL https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi
if ! command -v node >/dev/null || [ "$(node -v | cut -d. -f1 | tr -d v)" -lt 22 ]; then
    c_info "Memasang Node.js 22"
    curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
    apt-get install -y -qq nodejs
fi
command -v yarn >/dev/null || npm install -g yarn --silent

# ---------------------------------------------------------------- DATABASE
c_info "Membuat database (password acak, hanya disimpan di .env)"
DB_PASS="$(openssl rand -hex 24)"
mysql -u root <<SQL
CREATE DATABASE IF NOT EXISTS panel;
CREATE USER IF NOT EXISTS 'xdpanel'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
ALTER USER 'xdpanel'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON panel.* TO 'xdpanel'@'127.0.0.1' WITH GRANT OPTION;
FLUSH PRIVILEGES;
SQL

# ---------------------------------------------------------------- KODE
c_info "Mengunduh XD Panel ($BRANCH)"
mkdir -p "$(dirname "$DIR")"
git clone --depth 1 -b "$BRANCH" "$REPO" "$DIR"
cd "$DIR"
cp .env.example .env
chmod 640 .env

set_env() { # set_env KEY VALUE (nilai aman untuk sed: tanpa '|')
    if grep -q "^$1=" .env; then sed -i "s|^$1=.*|$1=$2|" .env; else echo "$1=$2" >>.env; fi
}
# APP_KEY harus ada SEBELUM composer: hook post-install composer menjalankan artisan.
set_env APP_KEY "base64:$(openssl rand -base64 32)"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction

set_env APP_URL "${SCHEME}://${XD_FQDN}"
set_env APP_TIMEZONE "$XD_TIMEZONE"
set_env APP_ENVIRONMENT_ONLY false
set_env DB_USERNAME xdpanel
set_env DB_PASSWORD "$DB_PASS"
set_env CACHE_DRIVER redis
set_env SESSION_DRIVER redis
set_env QUEUE_CONNECTION redis
set_env HASHIDS_SALT "$(openssl rand -hex 10)"
set_env MAIL_FROM_NAME '"XD Panel"'
# Tanpa SMTP beneran, notifikasi email gagal dan queue penuh — log cukup untuk install/VPS test.
set_env MAIL_MAILER log
set_env MAIL_HOST 127.0.0.1
set_env MAIL_FROM_ADDRESS "noreply@${XD_FQDN}"
set_env SESSION_SECURE_COOKIE "$([ "$SCHEME" = https ] && echo true || echo false)"
unset DB_PASS

c_info "Migrasi database + egg + paket awal"
php artisan migrate --seed --force
php artisan db:seed --class="Database\\Seeders\\XDPanelPlanSeeder" --force
if [ -f install/xd-shop-defaults.php ]; then
    php install/xd-shop-defaults.php || true
fi

build_frontend
chown -R www-data:www-data "$DIR"

# ---------------------------------------------------------------- LAYANAN
c_info "Cron + queue worker"
(crontab -u www-data -l 2>/dev/null | grep -v 'xdpanel/artisan schedule:run' || true
 echo "* * * * * php $DIR/artisan schedule:run >> /dev/null 2>&1") | crontab -u www-data -

cat >/etc/systemd/system/xdpanel-queue.service <<EOF
[Unit]
Description=XD Panel queue worker
After=redis-server.service

[Service]
User=www-data
Group=www-data
Restart=always
ExecStart=/usr/bin/php $DIR/artisan queue:work --queue=high,standard,low --sleep=3 --tries=3
StartLimitInterval=180
StartLimitBurst=30
RestartSec=5s

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
systemctl enable --now xdpanel-queue.service

c_info "Nginx"
rm -f /etc/nginx/sites-enabled/default
# Panel via IP: jadikan default server supaya juga menjawab http://127.0.0.1 (dipakai Wings di VPS yang sama).
LISTEN="80"; [ "$IS_IP" -eq 1 ] && LISTEN="80 default_server"
cat >/etc/nginx/sites-available/xdpanel.conf <<EOF
server {
    listen ${LISTEN};
    server_name ${XD_FQDN};
    root ${DIR}/public;
    index index.php;
    client_max_body_size 100m;
    client_body_timeout 120s;
    sendfile off;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        fastcgi_split_path_info ^(.+\.php)(/.+)\$;
        fastcgi_pass unix:/run/php/php${PHP_VER}-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param PHP_VALUE "upload_max_filesize = 100M \n post_max_size=100M";
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        fastcgi_param HTTP_PROXY "";
        fastcgi_intercept_errors off;
        fastcgi_buffer_size 16k;
        fastcgi_buffers 4 16k;
        fastcgi_connect_timeout 300;
        fastcgi_send_timeout 300;
        fastcgi_read_timeout 300;
    }

    location ~ /\.ht {
        deny all;
    }
}
EOF
ln -sf /etc/nginx/sites-available/xdpanel.conf /etc/nginx/sites-enabled/xdpanel.conf
nginx -t
systemctl reload nginx
touch "$DIR/storage/.xd-installed" # penanda: instalasi inti selesai (dipakai mode update)

if [ "${XD_SKIP_FIREWALL:-0}" != "1" ]; then
    c_info "Membuka port UFW (panel; termasuk 8080/2022 bila Wings di VPS yang sama)"
    open_xd_firewall_ports
fi

if [ "$XD_SSL" = "y" ]; then
    c_info "SSL Let's Encrypt"
    apt-get install -y -qq certbot python3-certbot-nginx
    LE_ARGS=(--register-unsafely-without-email)
    [ -n "${XD_LE_EMAIL:-}" ] && LE_ARGS=(-m "$XD_LE_EMAIL")
    if certbot --nginx -d "$XD_FQDN" --non-interactive --agree-tos --redirect "${LE_ARGS[@]}"; then
        c_ok "SSL aktif."
    else
        c_err "SSL gagal (cek DNS domain). Panel tetap jalan di http. Ulangi nanti: certbot --nginx -d $XD_FQDN"
        set_env APP_URL "http://${XD_FQDN}"
        set_env SESSION_SECURE_COOKIE false
        artisan config:clear
    fi
fi

# ---------------------------------------------------------------- ADMIN
if [ "${XD_SKIP_ADMIN:-0}" != "1" ]; then
    echo
    c_info "Buat akun admin pertama (password diketik tersembunyi, tidak disimpan di mana pun)"
    (cd "$DIR" && runuser -u www-data -- php artisan p:user:make --admin=1 </dev/tty)
fi

echo
c_ok "XD Panel terpasang: $(grep '^APP_URL=' "$DIR/.env" | cut -d= -f2)"
echo "Langkah berikutnya:"
echo "  1. Login, buka Admin > Locations lalu Admin > Nodes, buat node."
echo "  2. Di VPS node, pasang Wings:"
echo "     bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/wings.sh)"
