<?php

/*
|--------------------------------------------------------------------------
| XD Panel Branding
|--------------------------------------------------------------------------
|
| Satu tempat untuk identitas panel. Nilai bisa di-override lewat .env.
| Warna & font ada di resources/xdpanel/tokens.json.
|
*/

return [
    'name' => env('XD_BRAND_NAME', 'XD Panel'),
    'tagline' => env('XD_BRAND_TAGLINE', 'Panel Server'),

    // Path relatif terhadap folder public/
    'logo' => env('XD_BRAND_LOGO', '/xdpanel/brand/logo-lockup.png'),
    'logo_mark' => env('XD_BRAND_LOGO_MARK', '/xdpanel/brand/logo-mark.png'),
    'favicon' => [
        '16' => '/xdpanel/brand/favicon-16.png',
        '32' => '/xdpanel/brand/favicon-32.png',
        '180' => '/xdpanel/brand/favicon-180.png',
        '192' => '/xdpanel/brand/favicon-192.png',
    ],

    'theme_color' => '#09090f',

    // Gambar default untuk user tanpa foto profil (NO PROFILE). Kosong = ikon netral bawaan.
    // Untuk memakai gambar resmi: taruh file di public/xdpanel/brand/ lalu isi path-nya, mis.
    // XD_DEFAULT_AVATAR=/xdpanel/brand/no-profile.png
    'default_avatar' => env('XD_DEFAULT_AVATAR'),

    // Nest yang egg-nya ditampilkan sebagai "runtime" di landing & plans, dikelompokkan per judul.
    // 'nests' = nama nest (urutan = urutan tampil), 'author' opsional (null = cocokkan nama saja).
    // Nest & egg dibuat oleh database/Seeders/XDPanelEggSeeder.php.
    'runtime_groups' => [
        'Bot & Aplikasi' => ['nests' => ['NodeJS', 'Python', 'Bun', 'Golang', 'Lavalink'], 'author' => 'eggs@xdpanel.local'],
        'Minecraft' => ['nests' => ['Minecraft'], 'author' => 'eggs@xdpanel.local'],
        'Web Hosting' => ['nests' => ['Web Hosting'], 'author' => 'eggs@xdpanel.local'],
    ],

    // Custom domain per server. Trafik masuk lewat Caddy di tiap node (SSL otomatis), lihat
    // scripts/xdpanel-domains/ dan CUSTOMIZATION.md bagian "Custom domain".
    'domains' => [
        // Jumlah domain per server bila admin/paket belum mengatur (0 = fitur tidak tersedia).
        'default_limit' => (int) env('XD_DOMAIN_DEFAULT_LIMIT', 1),
        // IP publik tujuan record A. Kosong = hasil resolve FQDN node server.
        'proxy_ip' => env('XD_DOMAIN_PROXY_IP'),
        // Prefix record TXT verifikasi: _xdpanel.<domain>
        'txt_prefix' => '_xdpanel',
        // Domain yang tidak boleh dipakai user (domain panel sendiri otomatis ikut diblokir).
        'blocked' => array_filter(explode(',', (string) env('XD_DOMAIN_BLOCKED', ''))),
    ],

    'currency' => 'IDR',

    // Link tujuan tombol "Pesan" di halaman paket (mis. link WhatsApp/Telegram admin).
    // Kosong = tombol tampil "Segera hadir" (sistem order otomatis belum dibuat).
    'order_url' => env('XD_ORDER_URL'),

    'shop' => [
        'cekpay_base_url' => env('CEKPAY_BASE_URL', 'https://cekpay.kurrxdstore.my.id'),
        // Domain untuk email otomatis guest: username@{email_domain}
        'email_domain' => env('XD_SHOP_EMAIL_DOMAIN', 'gmail.com'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Nodes: kapasitas otomatis & port on-demand
    |--------------------------------------------------------------------------
    */
    'nodes' => [
        // Sinkronkan RAM/disk dari Wings saat node dibuat/diperbarui & lewat xdpanel:node-sync.
        'auto_sync' => env('XD_NODES_AUTO_SYNC', true),
        // Panel tidak menolak server baru karena total RAM/disk node (overallocate -1).
        'unlimited_overallocate' => env('XD_NODES_UNLIMITED', true),
        // Buat baris allocation + port acak bila pool kosong saat server dibuat.
        'auto_allocate' => env('XD_NODES_AUTO_ALLOCATE', true),
        'port_min' => (int) env('XD_NODES_PORT_MIN', 1025),
        'port_max' => (int) env('XD_NODES_PORT_MAX', 65535),
        'dynamic_port_attempts' => (int) env('XD_NODES_PORT_ATTEMPTS', 64),
    ],
];
