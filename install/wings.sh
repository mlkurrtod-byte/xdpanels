#!/usr/bin/env bash
# XD Panel - installer Wings (node) untuk Ubuntu 22.04 / 24.04 dan Debian 12. Terpisah dari panel.
#
#   bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/wings.sh)
#
# Memasang: Docker, Wings resmi Pterodactyl (systemd), SSL node (opsional),
# dan agen custom domain XD Panel (Caddy, opsional).
#
# Konfigurasi node: tempel perintah "Auto Deploy" dari panel (Admin > Nodes > node > Configuration >
# Generate Token) saat diminta, atau salin config.yml ke /etc/pterodactyl/config.yml secara manual.
# Token tidak disimpan oleh skrip ini selain di config.yml milik Wings.
set -euo pipefail

RAW="${XD_RAW:-https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main}"

c_ok() { printf '\033[1;32m%s\033[0m\n' "$*"; }
c_info() { printf '\033[1;35m==>\033[0m %s\n' "$*"; }
c_err() { printf '\033[1;31m%s\033[0m\n' "$*" >&2; }
ask() {
    local __var="$1" __q="$2" __def="${3:-}" __ans
    if [ -n "${!__var+x}" ]; then return; fi # sudah di-set lewat env (boleh kosong) = tidak ditanya
    read -r -p "$__q${__def:+ [$__def]}: " __ans </dev/tty || true
    printf -v "$__var" '%s' "${__ans:-$__def}"
}

[ "$(id -u)" -eq 0 ] || { c_err "Jalankan sebagai root (sudo -i)."; exit 1; }
. /etc/os-release
case "${ID}:${VERSION_ID}" in
    ubuntu:22.04 | ubuntu:24.04 | debian:12) ;;
    *) c_err "OS ${PRETTY_NAME} belum didukung. Pakai Ubuntu 22.04/24.04 atau Debian 12."; exit 1 ;;
esac
if systemd-detect-virt -c >/dev/null 2>&1 || [ "$(systemd-detect-virt 2>/dev/null)" = "openvz" ]; then
    c_err "VPS ini berbasis container (OpenVZ/LXC). Docker untuk Wings butuh KVM/dedicated."
    exit 1
fi

echo
c_ok "XD Panel - Wings installer"
ask XD_NODE_FQDN "Domain node untuk SSL Wings (mis. node1.domainmu.com), kosongkan kalau pakai IP" ""
if [ -n "$XD_NODE_FQDN" ]; then
    ask XD_LE_EMAIL "Email untuk Let's Encrypt" ""
fi
ask XD_DOMAINS "Pasang agen custom domain (Caddy, butuh port 80/443 bebas)? (y/n)" "y"

export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq ca-certificates curl gnupg tar

# ---------------------------------------------------------------- DOCKER
if ! command -v docker >/dev/null; then
    c_info "Memasang Docker"
    curl -fsSL https://get.docker.com | CHANNEL=stable sh
fi
systemctl enable --now docker

# ---------------------------------------------------------------- WINGS
c_info "Memasang Wings (rilis terbaru)"
ARCH="amd64"; [ "$(uname -m)" = "aarch64" ] && ARCH="arm64"
mkdir -p /etc/pterodactyl
# Unduh ke file sementara lalu pindahkan: menimpa binary yang sedang jalan langsung bisa gagal "Text file busy".
WINGS_TMP="$(mktemp)"
curl -fsSL -o "$WINGS_TMP" "https://github.com/pterodactyl/wings/releases/latest/download/wings_linux_${ARCH}"
chmod 755 "$WINGS_TMP"
mv -f "$WINGS_TMP" /usr/local/bin/wings

cat >/etc/systemd/system/wings.service <<'EOF'
[Unit]
Description=Pterodactyl Wings Daemon
After=docker.service
Requires=docker.service
PartOf=docker.service

[Service]
User=root
WorkingDirectory=/etc/pterodactyl
LimitNOFILE=4096
PIDFile=/var/run/wings/daemon.pid
ExecStart=/usr/local/bin/wings
Restart=on-failure
StartLimitInterval=180
StartLimitBurst=30
RestartSec=5s

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
systemctl enable wings >/dev/null

# ---------------------------------------------------------------- SSL NODE
if [ -n "$XD_NODE_FQDN" ]; then
    c_info "SSL untuk $XD_NODE_FQDN (certbot standalone)"
    apt-get install -y -qq certbot
    LE_ARGS=(--register-unsafely-without-email)
    [ -n "${XD_LE_EMAIL:-}" ] && LE_ARGS=(-m "$XD_LE_EMAIL")
    systemctl stop caddy 2>/dev/null || true
    # Saat perpanjangan otomatis, Caddy (agen domain) dihentikan sebentar supaya port 80 bebas.
    if certbot certonly --standalone -d "$XD_NODE_FQDN" --non-interactive --agree-tos "${LE_ARGS[@]}" \
        --pre-hook "systemctl stop caddy || true" \
        --post-hook "systemctl start caddy || true; systemctl restart wings || true"; then
        c_ok "Sertifikat ada di /etc/letsencrypt/live/$XD_NODE_FQDN/ - centang 'Use SSL' di pengaturan node panel."
    else
        c_err "SSL node gagal (cek DNS $XD_NODE_FQDN). Wings tetap bisa dipakai tanpa SSL."
    fi
    systemctl start caddy 2>/dev/null || true
fi

# ---------------------------------------------------------------- KONFIGURASI
if [ ! -f /etc/pterodactyl/config.yml ]; then
    echo
    c_info "Konfigurasi node"
    echo "Di panel: Admin > Nodes > (node) > Configuration > Generate Token, lalu salin perintah Auto Deploy."
    echo "Tempel perintahnya di sini (atau tekan Enter untuk melewati dan isi config.yml manual nanti):"
    DEPLOY=""
    read -r -s DEPLOY </dev/tty || true
    echo
    if [[ "$DEPLOY" =~ wings[[:space:]]+configure ]]; then
        ARGS="${DEPLOY#*wings configure}"
        # Hanya argumen milik "wings configure" yang dipakai; tidak ada perintah lain yang dijalankan.
        if [[ "$ARGS" =~ ^[[:space:]A-Za-z0-9_./:=\"\'-]+$ ]]; then
            (cd /etc/pterodactyl && eval "/usr/local/bin/wings configure $ARGS") && c_ok "config.yml dibuat."
        else
            c_err "Perintah tidak dikenali, dilewati."
        fi
    fi
    unset DEPLOY ARGS
fi

wings_stable() { # aktif dan tidak restart selama beberapa detik
    local before
    for _ in $(seq 1 6); do systemctl is-active --quiet wings && break; sleep 2; done
    before="$(systemctl show -p NRestarts --value wings 2>/dev/null || echo 0)"
    sleep 6
    systemctl is-active --quiet wings && [ "$(systemctl show -p NRestarts --value wings 2>/dev/null || echo 0)" = "$before" ]
}

if [ -f /etc/pterodactyl/config.yml ]; then
    # Cek: panel bisa dihubungi dari node ini? (Wings mati saat start kalau panel tidak bisa diakses)
    REMOTE="$(sed -n "s/^remote:[[:space:]]*['\"]\{0,1\}\([^'\"]*\)['\"]\{0,1\}[[:space:]]*$/\1/p" /etc/pterodactyl/config.yml | head -n1)"
    if [ -n "$REMOTE" ]; then
        CODE="$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "${REMOTE%/}/api/remote/servers" || true)"
        if [ "$CODE" = "000" ] || [ -z "$CODE" ]; then
            c_err "Panel ($REMOTE) TIDAK bisa dihubungi dari node ini. Cek firewall panel / DNS / URL panel."
        elif [ "${CODE:0:1}" = "5" ]; then
            c_err "Panel ($REMOTE) menjawab error HTTP $CODE. Cek log panel: storage/logs/laravel-*.log"
        fi
    fi
    if ip -4 route 2>/dev/null | grep -q '^172\.18\.' && ! ip link show pterodactyl0 >/dev/null 2>&1; then
        c_err "Subnet 172.18.0.0/16 sudah dipakai interface lain; network Docker Wings bisa bentrok."
    fi

    systemctl restart wings
    if wings_stable; then
        c_ok "Wings berjalan."
    else
        c_err "Wings gagal start. Diagnosa otomatis (wings --debug, 20 detik):"
        systemctl stop wings
        (cd /etc/pterodactyl && timeout 20 /usr/local/bin/wings --debug 2>&1 || true) | grep -viE 'token' | tail -n 30 >&2 || true
        systemctl start wings || true
        c_err "Kirim output di atas untuk diperbaiki. Log lengkap: journalctl -u wings -n 50 --no-pager"
    fi
else
    c_err "config.yml belum ada. Setelah mengisi /etc/pterodactyl/config.yml jalankan: systemctl start wings"
fi

# ---------------------------------------------------------------- AGEN DOMAIN
if [ "$XD_DOMAINS" = "y" ]; then
    if ss -ltnp 2>/dev/null | grep -E ':(80|443)\s' | grep -vq caddy; then
        c_err "Port 80/443 sudah dipakai program lain (mis. nginx panel). Agen custom domain DILEWATI."
        c_err "Custom domain butuh node tanpa web server lain, atau panel di VPS terpisah."
    elif [ ! -f /etc/pterodactyl/config.yml ]; then
        c_err "Agen custom domain dilewati karena Wings belum dikonfigurasi. Jalankan skrip ini lagi setelahnya."
    else
        TMP="$(mktemp -d)"
        curl -fsSL -o "$TMP/install.sh" "$RAW/scripts/xdpanel-domains/install.sh"
        curl -fsSL -o "$TMP/xdpanel-domain-sync.sh" "$RAW/scripts/xdpanel-domains/xdpanel-domain-sync.sh"
        XD_ACME_EMAIL="${XD_LE_EMAIL:-}" bash "$TMP/install.sh"
        rm -rf "$TMP"
    fi
fi

echo
c_ok "Selesai. Buka port: 8080 (Wings API), 2022 (SFTP), port server di allocation, dan 80/443 untuk custom domain."
