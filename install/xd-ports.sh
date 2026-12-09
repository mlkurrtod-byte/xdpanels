#!/usr/bin/env bash
# XD Panel — buka port standar di UFW (aman dipanggil berkali; tidak memaksa enable UFW).
# Sumber: install/panel.sh, install/wings.sh, install/test.sh

open_xd_firewall_ports() {
    command -v ufw >/dev/null 2>&1 || return 0

    local rules=(
        80/tcp
        443/tcp
        8080/tcp
        2022/tcp
    )
    if [ "${XD_OPEN_ALLOC_PORTS:-0}" = "1" ]; then
        rules+=(
            25565:25600/tcp
            25565:25600/udp
            30000:30050/tcp
            30000:30050/udp
        )
    fi

    local p
    for p in "${rules[@]}"; do
        ufw allow "$p" >/dev/null 2>&1 || true
    done

    if ufw status 2>/dev/null | grep -q "Status: active"; then
        ufw reload >/dev/null 2>&1 || true
        c_info "UFW: aturan panel/Wings/allocation diperbarui."
    else
        c_info "UFW tidak aktif — aturan port disimpan (aktif otomatis bila UFW nanti dinyalakan)."
    fi
}

warn_provider_firewall() {
    c_err "Buka juga port di firewall provider/cloud (security group): 80, 443, 8080, 2022"
    if [ "${XD_OPEN_ALLOC_PORTS:-0}" = "1" ]; then
        c_err "  serta 25565-25600 dan 30000-30050 (tcp+udp) untuk server game/web."
    fi
    c_err "Admin → Nodes mem‑ping Wings dari browser Anda; tanpa 8080 dari internet hati tetap merah meski Wings jalan."
}