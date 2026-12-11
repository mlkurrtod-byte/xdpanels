# XD Panel

Panel hosting bot, web app & Minecraft berbasis **[Pterodactyl Panel](https://github.com/pterodactyl/panel) v1.15.3**
(lisensi MIT). Tampilan baru (gelap/ungu), website publik + katalog paket Rupiah, langganan per server,
custom domain dengan SSL otomatis, dan egg siap pakai.

> Panel memakai **Wings resmi Pterodactyl** apa adanya. API, Wings & sistem izin bawaan tidak diubah.

## Mulai cepat

Semua perintah dijalankan sebagai **root** di Ubuntu 22.04 / 24.04 atau Debian 12.

| Mau apa | Perintah |
|---|---|
| **Coba-coba** (panel + Wings 1 VPS, tanpa setting) | `bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/test.sh)` |
| Pasang **panel** saja (produksi) | `bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/panel.sh)` |
| Pasang **Wings** / node (produksi) | `bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/wings.sh)` |
| **Update** panel | jalankan lagi perintah panel di atas, pilih `y` |
| **Hapus total** | `bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/uninstall.sh)` |

Penjelasan tiap perintah ada di bawah.

## Fitur

- **Website publik** (`/`, `/plans`) - paket & harga diambil dari database, dikelola di Admin → Plans.
- **Shop otomatis + CekPay** - checkout `/order/{slug}`, invoice `/invoice/{uuid}`, pembayaran via [CekPay](https://cekpay.kurrxdstore.my.id/docs) (`expected_amount` = harga + kode unik), provisioning server setelah `PAID` (guest: username/password; user login: menu **Shop** di panel).
- **Langganan per server** - masa aktif, perpanjang, suspend otomatis saat habis (Admin → Subscriptions).
- **Egg per runtime** (satu nest per runtime):

  | Nest | Egg |
  |---|---|
  | NodeJS, Python, Bun, Golang | Generic (parkervcp-style): git clone, deps on start, `PORT` + `HOST=0.0.0.0` selalu di-set |
  | Lavalink | Lavalink (Java 21) |
  | Minecraft | Paper, Purpur, Folia, Vanilla, Fabric, Quilt, Forge, NeoForge, Velocity, BungeeCord, Bedrock (resmi), PocketMine-MP, PowerNukkitX |
  | Web Hosting | Static Website (Caddy), PHP Website (FrankenPHP) - cukup upload file ke `public_html` |

- **Web app gaya Heroku** - app yang `listen(process.env.PORT)` langsung bisa dibuka di `http://IP-node:port`.
- **Custom domain per server** - saklar ON/OFF (default OFF), verifikasi DNS (A + TXT), SSL Let's Encrypt otomatis
  lewat Caddy di node, jatah domain per paket (default 1) dan bisa di-override admin per server.
- Foto profil, logo runtime, layout responsif (aman di layar 390px).

## Kebutuhan

| | Panel | Node (Wings) |
|---|---|---|
| OS | Ubuntu 22.04 / 24.04 atau Debian 12 | Ubuntu 22.04 / 24.04 atau Debian 12 |
| Virtualisasi | bebas | **KVM / dedicated** (bukan OpenVZ/LXC, karena butuh Docker) |
| RAM | min. 2 GB (build tampilan; < 2.5 GB otomatis dibuat swap 2 GB) | sesuai server yang mau dijalankan |
| Akses | root | root |

Panel dan Wings **boleh** satu VPS. Tapi **custom domain** butuh port 80/443 di node, jadi kalau mau fitur itu,
taruh panel di VPS lain (atau node tanpa nginx panel).

## Instal cepat untuk TEST (panel + Wings, 1 VPS, tanpa setting)

Cocok untuk coba-coba. Tidak ada pertanyaan sama sekali, tinggal tunggu (~10-20 menit):

```bash
bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/test.sh)
```

Hasilnya:

- Panel di `http://IP_VPS` (tanpa SSL), Wings di `http://IP_VPS:8080`, SFTP port `2022`.
- Location `local` + node `Node-1` sudah dibuat dan tersambung; kapasitas node **unlimited** (-1) dan RAM disinkron dari Wings; **port server otomatis** (tanpa isi allocation manual).
- Akun admin `admin` dengan **password acak yang ditampilkan sekali** di akhir (tidak disimpan di file/log).
  Catat, lalu ganti password setelah login.

Tinggal buka panel, login, lalu buat server. Kalau provider VPS punya firewall sendiri, buka port
`80`, `8080`, `2022`, dan **`1025-65535` tcp/udp** bila `XD_OPEN_ALLOC_PORTS=1` (port server otomatis). Agen custom domain tidak dipasang di mode test
(port 80 dipakai panel). Untuk produksi pakai installer biasa di bawah (domain + SSL).

## Instal panel (produksi)

Login sebagai root di VPS panel, lalu:

```bash
bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/panel.sh)
```

Skrip akan bertanya domain/IP panel, SSL (Let's Encrypt), zona waktu, lalu data akun admin. **Password admin
diketik di prompt tersembunyi** dan tidak disimpan di file/log mana pun. Password database dibuat acak dan
hanya ditulis ke `/var/www/xdpanel/.env`.

Yang dipasang: PHP 8.3, Nginx, MariaDB, Redis, Composer, Node.js 22 (untuk build), queue worker
`xdpanel-queue.service`, cron `schedule:run`, egg & paket awal.

**Update panel** - jalankan perintah yang sama; skrip mendeteksi instalasi lama dan menawarkan update
(git pull, composer, migrate, build ulang). Kalau instalasi sebelumnya gagal di tengah jalan, skrip
otomatis membersihkan sisanya dan memasang ulang dari awal.

## Instal Wings / node (produksi, terpisah)

1. Di panel: **Admin → Locations** buat lokasi, lalu **Admin → Nodes → Create New**.
   Isi FQDN node, centang *Use SSL* kalau node punya domain. **Tidak perlu** mengisi RAM/disk/port manual (mode XD: unlimited + sync otomatis).
2. Di VPS node (root):

   ```bash
   bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/wings.sh)
   ```

3. Saat diminta, tempel perintah **Auto Deploy** dari *Admin → Nodes → (node) → Configuration → Generate Token*.
   (Input disembunyikan; hanya argumen `wings configure` yang dijalankan.) Bisa juga dilewati lalu salin
   `config.yml` manual ke `/etc/pterodactyl/config.yml`, kemudian `systemctl restart wings`.
4. Setelah Wings online, dari folder panel jalankan: `php artisan xdpanel:node-sync --all` (atau `php install/xd-node-sync.php`) agar RAM/disk node mengikuti VPS. Port server **dibuat otomatis** saat provisioning; tab Allocation hanya untuk melihat/menghapus.

Skrip Wings memasang Docker, Wings rilis terbaru, SSL node (certbot, opsional) dan **agen custom domain**
(Caddy + timer sinkron tiap menit, opsional).

**Port yang perlu dibuka di node:** `8080` (Wings — **wajib dari internet** supaya hati hijau di Admin → Nodes),
`2022` (SFTP), rentang **1025-65535** (tcp/udp) untuk port server otomatis bila `XD_OPEN_ALLOC_PORTS=1`, dan `80`/`443` untuk custom domain. Installer membuat aturan **UFW**
otomatis; buka juga port yang sama di **firewall provider** (security group).

**Env opsional node** (`.env`): `XD_NODES_UNLIMITED=true`, `XD_NODES_AUTO_ALLOCATE=true`, `XD_NODES_PORT_MIN=1025`, `XD_NODES_PORT_MAX=65535`.

### Opsi tanpa pertanyaan (lanjutan)

Semua pertanyaan installer bisa dijawab lewat environment variable, misalnya:

```bash
XD_FQDN=panel.domainmu.com XD_SSL=y XD_LE_EMAIL=kamu@domainmu.com bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/panel.sh)
```

| Skrip | Variabel |
|---|---|
| `panel.sh` | `XD_FQDN`, `XD_SSL=y/n`, `XD_LE_EMAIL`, `XD_TIMEZONE`, `XD_BRANCH`, `XD_UPDATE=y/n`, `XD_SKIP_ADMIN=1`, `XD_SKIP_FIREWALL=1` |
| `wings.sh` | `XD_NODE_FQDN`, `XD_LE_EMAIL`, `XD_DOMAINS=y/n`, `XD_WINGS_CONFIGURE=1`, `XD_RESTART_WINGS=y`, `XD_OPEN_ALLOC_PORTS=1`, `XD_SKIP_FIREWALL=1` |
| `test.sh` | `XD_TEST_SKIP_BOOTSTRAP=1`, `XD_NODE_ID` (wajib jika skip bootstrap), `XD_TIMEZONE` |
| `uninstall.sh` | `XD_YES=1` (tanpa konfirmasi) |

`wings.sh` **default hanya memasang** Docker + binary Wings (tidak menimpa `config.yml`, tidak prompt Auto Deploy).
Salin config dari panel atau jalankan dengan `XD_WINGS_CONFIGURE=1`.

Password admin sengaja **tidak** bisa diisi lewat variabel, supaya tidak tersimpan di history/log.

## Pengaturan `.env` (opsional)

| Variabel | Fungsi |
|---|---|
| `XD_BRAND_NAME`, `XD_BRAND_TAGLINE`, `XD_BRAND_LOGO`, `XD_BRAND_LOGO_MARK` | Nama & logo brand |
| `XD_DEFAULT_AVATAR` | Gambar profil default |
| `XD_ORDER_URL` | Link eksternal jika shop internal mati. Bila shop aktif (Admin → Shop), tombol mengarah ke `/order/{slug}` |
| `CEKPAY_BASE_URL` | Base URL API CekPay (default `https://cekpay.kurrxdstore.my.id`) |
| `XD_SHOP_EMAIL_DOMAIN` | Suffix email guest otomatis: `username@{domain}` (default `gmail.com`) |
| `XD_DOMAIN_PROXY_IP` | IP yang ditampilkan untuk record A custom domain (kosong = IP dari FQDN node) |
| `XD_DOMAIN_DEFAULT_LIMIT` | Jatah domain untuk server tanpa paket (default 1) |
| `XD_DOMAIN_BLOCKED` | Domain yang tidak boleh dipakai, pisah koma |

Setelah mengubah `.env`: `cd /var/www/xdpanel && php artisan config:clear`.

## Custom domain - cara pakai (user)

1. Buka server → **Domains** → nyalakan saklar → **Add Domain**, pilih port tujuan.
2. Di DNS provider, tambah record **A** ke IP node dan **TXT** `_xdpanel.<domain>` sesuai yang ditampilkan.
   Kalau pakai Cloudflare: **DNS only** (awan abu-abu).
3. Klik **Check DNS**. Setelah terverifikasi, SSL terbit otomatis dalam ±1-2 menit → status **Active**.

## Uninstall total

Menghapus panel, database, Wings, **semua server game**, agen custom domain, dan semua paket yang dipasang
installer (PHP, MariaDB, Nginx, Redis, Node, Composer, Certbot, Docker, Caddy, swap). Website/database/container
lain di VPS yang sama ikut hilang.

```bash
bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/uninstall.sh)
```

Skrip minta konfirmasi (ketik `HAPUS`). Tanpa konfirmasi:

```bash
XD_YES=1 bash <(curl -fsSL https://raw.githubusercontent.com/mlkurrtod-byte/xdpanels/main/install/uninstall.sh)
```

## Perintah berguna

```bash
systemctl status xdpanel-queue                    # queue worker panel
systemctl status wings                            # status Wings
journalctl -u wings -n 50                         # log Wings
journalctl -u xdpanel-domain-sync -n 20           # log agen custom domain
tail -n 50 /var/www/xdpanel/storage/logs/laravel-*.log   # log error panel
cd /var/www/xdpanel && php artisan p:user:make    # tambah user/admin
```

## Status pengujian

Sudah dites di lokal: API & izin custom domain, admin, build tampilan, tes otomatis (lihat
[`docs/TEST_CHECKLIST.md`](docs/TEST_CHECKLIST.md)). **Belum dites di VPS sungguhan:** skrip installer
(`test.sh`, `panel.sh`, `wings.sh`, `uninstall.sh`), instal/jalan egg (butuh Wings + Docker), dan penerbitan
SSL custom domain. Laporkan masalah lewat [Issues](https://github.com/mlkurrtod-byte/xdpanels/issues)
beserta output terminalnya.

## Dokumentasi pengembang

- [`CUSTOMIZATION.md`](CUSTOMIZATION.md) - peta file, warna/brand, egg, custom domain, cara build.
- [`docs/TEST_CHECKLIST.md`](docs/TEST_CHECKLIST.md) - checklist tes & buktinya.

## Lisensi

XD Panel adalah modifikasi Pterodactyl® Panel dan tetap memakai **lisensi MIT** - lihat [`LICENSE.md`](LICENSE.md).
Pterodactyl® adalah merek dagang Dane Everitt dan kontributornya; proyek ini tidak berafiliasi dengan
Pterodactyl. Logo runtime dari [Simple Icons](https://simpleicons.org) (CC0) dan Font Awesome Free (CC BY 4.0).
