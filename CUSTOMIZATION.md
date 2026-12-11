# XD Panel — Panduan Kustomisasi

XD Panel adalah fork dari [Pterodactyl Panel](https://github.com/pterodactyl/panel) v1.15.3 (lisensi MIT).
Backend & fitur inti tetap Pterodactyl; yang diubah adalah identitas, tampilan, dan tambahan egg.
Rencana besar platform (landing, plans, order, provisioning, monitoring) ada di
[`docs/platform-plan/AUDIT_AND_PLAN.md`](docs/platform-plan/AUDIT_AND_PLAN.md).

---

## 1. Ganti identitas (nama, logo, favicon)

| Mau ganti | Edit di |
|---|---|
| Nama panel & tagline | `.env` → `XD_BRAND_NAME`, `XD_BRAND_TAGLINE` (default di `config/xdpanel.php`) |
| Logo login (besar) | `public/xdpanel/brand/logo-lockup.png` atau `.env` `XD_BRAND_LOGO` |
| Logo navbar / sidebar admin | `public/xdpanel/brand/logo-mark.png` atau `.env` `XD_BRAND_LOGO_MARK` |
| Favicon | `public/xdpanel/brand/favicon-*.png` (path di `config/xdpanel.php`) |

Setelah ubah `.env` / config: `php artisan config:clear`.

## 2. Ganti warna & font (satu tempat)

Semua token ada di **`resources/xdpanel/tokens.json`**:

- `color.gray` → skala abu-abu (background, teks, border). Dipetakan ke `gray` & `neutral` Tailwind.
- `color.accent` → warna utama (sekarang ungu). Dipetakan ke `blue`, `primary`, `cyan`, `accent` Tailwind.
- `surface`, `radius`, `shadow`, `font` → kartu glass, sudut, bayangan, font.

Token dipakai di dua tempat secara otomatis:

1. **Frontend React** — `tailwind.config.js` membaca file ini saat build → perlu `build` ulang.
2. **Admin & Blade** — `resources/views/xdpanel/head.blade.php` mengubahnya jadi CSS variables `--xd-*` → cukup refresh.

### Tema admin (`public/xdpanel/admin.css`)

Tiga lapis, jangan menambal per halaman:

1. `tokens.json` → variabel `--xd-*` (warna merek).
2. Blok `:root` di atas `admin.css` → variabel peran `--xa-*`: permukaan (`--xa-surface`, `--xa-field`),
   teks (`--xa-text`, `--xa-text-soft` untuk label, `--xa-text-muted` untuk helper text, `--xa-placeholder`),
   status, radius, jarak, tinggi kontrol. **Ubah kontras/kepadatan di sini.**
3. Bagian komponen (box, tabel, form, tombol, modal, select2, tooltip, SweetAlert, Ace editor, responsive)
   hanya memakai `var(--xa-*)`.

Aturan tombol admin: aksi utama (`btn-primary`/`btn-success`) ungu, sekunder (`btn-default`) bergaris,
berbahaya (`btn-danger`) merah. Konfirmasi hapus: tambahkan `data-xd-confirm="pesan"` di `<form>`
(ditangani `public/xdpanel/admin.js`).

Catatan penting: jangan beri `position` + `z-index` pada `.content-wrapper` atau `backdrop-filter` pada `.box` —
keduanya membuat stacking context sehingga modal Bootstrap tertutup backdrop (bug lama modal "Create Location").

### Tema user (React)

Komponen dasar yang sudah disesuaikan: `elements/Button.tsx` (tombol lama), `elements/button/style.module.css`
(tombol baru: primary ungu solid, secondary bergaris, danger merah), `elements/Modal.tsx`, `Select.tsx`, `Switch.tsx`,
`Input.tsx`, `Label.tsx`, kartu (`GreyRowBox`, `ContentBox`, `TitledGreyBox`), `server/console/style.module.css`
(kartu statistik & terminal). Warna lain otomatis ikut karena skala `gray`/`neutral`/`blue`/`primary` Tailwind
sudah dipetakan ke token XD.

Screenshot sebelum/sesudah: `docs/ui-review/before/` dan `docs/ui-review/after/`.

Font Inter disajikan dari `public/xdpanel/fonts/`. Ganti font: taruh file `.woff2` baru di sana,
ubah `@font-face` di `head.blade.php`, dan nama font di `tokens.json`.

## 3. Peta file UI

### Frontend user (React + TypeScript) — `resources/scripts/`
| File | Fungsi |
|---|---|
| `components/App.tsx` | Router utama (`/auth`, `/server/:id`, dashboard) |
| `routers/routes.ts` | Daftar menu akun & menu server (Console, Files, dst.) |
| `components/layout/AppShell.tsx` | **XD**: kerangka halaman — sidebar kiri (satu-satunya navigasi), drawer di mobile, top bar (cari, avatar, logout) |
| `routers/DashboardRouter.tsx` / `ServerRouter.tsx` | Mengisi bagian sidebar "Akun" / "Server" (menu server difilter permission) |
| `components/server/ServerStatusBadge.tsx` | Badge status server (running/offline/suspended/installing) |
| `components/Avatar.tsx` | Foto profil + placeholder NO PROFILE |
| `components/dashboard/account/AvatarUploader.tsx` | Upload/ganti/hapus foto profil di Akun Saya |
| `components/auth/LoginFormContainer.tsx` | Kartu login/lupa password/reset |
| `components/dashboard/DashboardContainer.tsx` | Halaman dashboard (daftar server) |
| `components/dashboard/ServerRow.tsx` | Baris server di dashboard |
| `components/server/**` | Halaman console, files, databases, schedules, backups, network, startup, settings |
| `components/elements/**` | Komponen dasar: Button, Input, Label, Dialog, GreyRowBox (kartu), TitledGreyBox, PageContentBlock |
| `assets/css/GlobalStylesheet.ts` | Style global (latar solid, `.xd-glass` = kartu solid, scrollbar) |
| `state/settings.ts` | Tipe `SiteConfiguration` (termasuk `brand`) |

### Blade
| File | Fungsi |
|---|---|
| `resources/views/templates/wrapper.blade.php` | `<head>` untuk halaman React (title, favicon) |
| `resources/views/templates/{auth,base}/core.blade.php` | Wadah `#app` React |
| `resources/views/xdpanel/head.blade.php` | **XD**: favicon, font, CSS variables |
| `resources/views/layouts/admin.blade.php` | Layout admin (sidebar, navbar, footer) |
| `resources/views/admin/**` | 40 halaman admin |
| `resources/views/admin/index.blade.php` | **XD**: Admin Overview (statistik live) |

### Admin assets
| File | Fungsi |
|---|---|
| `public/themes/pterodactyl/**` | AdminLTE, Bootstrap 3, jQuery bawaan (**jangan diedit**) |
| `public/xdpanel/admin.css` | **XD**: tema admin gelap solid + aksen ungu (override, dimuat terakhir) |
| `public/xdpanel/no-profile.svg` | Gambar default NO PROFILE (dipakai admin) |

### Backend kecil milik XD
| File | Fungsi |
|---|---|
| `config/xdpanel.php` | Branding + `default_avatar` |
| `app/XDPanel/Services/AvatarService.php` | Simpan/hapus/URL foto profil |
| `app/XDPanel/Http/Controllers/Client/AvatarController.php` + `routes/xdpanel-web.php` | API upload/hapus + penyaji gambar |
| `resources/views/xdpanel/avatar.blade.php` | Partial `<img>` avatar untuk halaman admin |
| `app/Http/ViewComposers/AssetComposer.php` | Mengirim `brand` ke React (`window.SiteConfiguration.brand`) |
| `app/XDPanel/Admin/OverviewStats.php` | Query read-only untuk Admin Overview |
| `database/Seeders/XDPanelEggSeeder.php` + `database/Seeders/xdpanel-eggs/` | Nest per runtime (lihat bagian 5) |

## 4. Alur render

```
Browser → routes/base.php (/{react}) → Base\IndexController → templates/base/core.blade.php
       → wrapper.blade.php (+ xdpanel/head) → public/assets/main.js (React)
       → React memanggil /api/client/* (data server) dan websocket Wings (console)

Browser → routes/admin.php (/admin/*) → Admin\*Controller → resources/views/admin/*.blade.php
       → layouts/admin.blade.php (+ xdpanel/head + xdpanel/admin.css)
```

- Ubah tampilan halaman user → edit `resources/scripts/**` lalu build.
- Ubah tampilan admin → edit `public/xdpanel/admin.css` / `resources/views/admin/**`, cukup refresh.

## 5. Nest & egg (satu nest per runtime)

| Nest | Egg |
|---|---|
| NodeJS | NodeJS |
| Python | Python |
| Bun | Bun |
| Golang | Golang |
| Lavalink | Lavalink |
| Minecraft | Paper, Purpur, Folia, Vanilla, Fabric, Quilt, Forge, NeoForge, Velocity, BungeeCord, Bedrock (Official), PocketMine-MP, PowerNukkitX |
| Web Hosting | Static Website (Caddy), PHP Website (FrankenPHP) |

```powershell
php database/Seeders/xdpanel-eggs/build.php
php artisan db:seed --class="Database\Seeders\XDPanelEggSeeder" --force
```

- Semua egg dibuat oleh `database/Seeders/xdpanel-eggs/build.php` → menghasilkan `xdpanel-eggs/<nest>/_nest.json` +
  `egg-*.json`. Jangan edit JSON manual; ubah `build.php` lalu jalankan dua perintah di atas.
- Seeder idempotent: egg XD dicari berdasarkan author + nama di semua nest XD, jadi egg lama **dipindah** (server ikut
  pindah nest) dan tidak dobel. Nest lama "XD Panel Apps" dihapus otomatis kalau sudah kosong.
- `DatabaseSeeder` hanya memanggil `XDPanelEggSeeder`; file `NestSeeder.php`, `EggSeeder.php`, `eggs/` bawaan sengaja
  tetap ada supaya merge upstream tidak konflik.
- Image: `ghcr.io/parkervcp/yolks` (Node, Python, Bun, Java, debian) dan `ghcr.io/pterodactyl/yolks` (Go, Java).
  Installer Java: `ghcr.io/parkervcp/installers:java_25`. Tag dicek langsung di ghcr (Des 2026).
- Paper/Folia/Velocity memakai API **fill.papermc.io v3** (API v2 sudah mati/410).
- Nukkit klasik **tidak** disediakan karena CI-nya down (502); pakai PowerNukkitX.

**Bot & web app (gaya Heroku + parkervcp).** Egg Node/Python/Bun/Go mengikuti generic parkervcp (git clone, `npm install` /
`pip install` di start), plus **selalu** `export PORT={{SERVER_PORT}} HOST=0.0.0.0` sebelum app jalan. Web app cukup
`listen(process.env.PORT)`. Node: `.js` → `node`, `.ts` → `npx tsx` (Node 18–24). Override penuh lewat `START_COMMAND`
(mis. `npm start`, `gunicorn app:app -b 0.0.0.0:$PORT`). Tidak ada `WEB_MODE` / `AUTO_DEPS` — tidak ada exit palsu saat
start. Setelah ubah `build.php`: `php database/Seeders/xdpanel-eggs/build.php`, seed egg, lalu
`php install/xd-refresh-server-startup.php` di panel produksi.

**Web Hosting.** Yolks tidak punya image nginx/php, jadi egg memakai binary resmi di image `parkervcp/yolks:debian`:
- Static Website: Caddy `file-server` dari `WEB_ROOT` (default `public_html`), opsi `SPA_MODE` & `DIR_LISTING`.
- PHP Website: FrankenPHP (Caddy + PHP) `php-server`, `composer.phar` ikut terpasang, `php.ini` di folder server (PHPRC).
User cukup upload file lewat File Manager/SFTP ke `public_html`.

**Logo runtime** — satu sumber: `resources/xdpanel/runtimes.json` (`marks`: file, warna tile, warna logo, skala;
`aliases`: nama egg → mark, mis. semua egg Minecraft → `minecraft`). Dipakai oleh:
- Website publik: `resources/views/xdpanel/site/partials/runtime-mark.blade.php` (SVG inline).
- Panel React: `resources/scripts/components/elements/RuntimeIcon.tsx` (import JSON, CSS mask).
File SVG di `public/xdpanel/runtimes/`: Node.js, Bun, Python, Go, PHP, HTML5 dari [Simple Icons](https://simpleicons.org)
(CC0); Lavalink ikon musik Font Awesome Free (CC BY 4.0); **Minecraft = grass block buatan sendiri** (bukan logo resmi).
SVG hanya boleh berisi `<path>`. Nama egg yang tidak dikenal tampil sebagai 2 huruf / ikon server.

Grup runtime di landing/plans: `config/xdpanel.php` → `runtime_groups` (daftar nama nest per grup).

## 5a. Custom domain per server

Alur: user buka **server → Domains**, nyalakan saklar (default **OFF**), tambah domain + pilih port tujuan →
pasang record **A** (ke IP node) dan **TXT** `_xdpanel.<domain>` = `xdpanel-verify=<token>` → **Check DNS** →
setelah terverifikasi, agen di node memasang reverse proxy Caddy + SSL Let's Encrypt otomatis → status **Active**.

| Bagian | File |
|---|---|
| Tabel | `platform_domains`, `platform_domain_settings` (ON/OFF + override limit), kolom `platform_plans.domains` |
| Model / logika | `app/XDPanel/Models/Domain.php`, `DomainSettings.php`, `app/XDPanel/Services/DomainService.php` |
| API user | `routes/xdpanel-client.php` → `/api/client/xd/servers/{server}/domains` (`DomainController`) |
| API node | `routes/xdpanel-remote.php` → `/api/remote/xd/domains` (token node Wings, `DomainSyncController`) |
| Izin subuser | `domain.read/create/update/delete` di `app/Models/Permission.php` |
| UI user | `resources/scripts/components/server/domains/*`, `resources/scripts/api/server/xd/domains.ts` |
| Admin | Subscriptions → server → kotak "Custom domains" (`DomainAdminController`); Plans → field "Custom domains" |
| Agen node | `scripts/xdpanel-domains/install.sh` + `xdpanel-domain-sync.sh` |

**Limit domain** per server: override admin → nilai `domains` paket server → `XD_DOMAIN_DEFAULT_LIMIT` (default 1).

**Env (opsional)** di `.env` panel:
- `XD_DOMAIN_PROXY_IP` — IP publik yang ditampilkan untuk record A. Kosong = IP dari FQDN node.
- `XD_DOMAIN_DEFAULT_LIMIT` — limit untuk server tanpa paket.
- `XD_DOMAIN_BLOCKED` — daftar domain (pisah koma) yang tidak boleh dipakai. Host panel & FQDN node selalu diblokir.

**Pasang di tiap node Wings** (Debian/Ubuntu, port 80/443 harus bebas):
```bash
sudo bash scripts/xdpanel-domains/install.sh
```
Installer memasang Caddy (repo resmi) + `jq`, menulis `/etc/caddy/Caddyfile` yang meng-import
`/etc/caddy/xdpanel/*.caddy`, lalu systemd timer menjalankan `xdpanel-domain-sync` tiap menit. Agen memakai token node
dari `/etc/pterodactyl/config.yml` (tidak ada kredensial baru, tidak ada yang ditulis ke log). Cek:
`journalctl -u xdpanel-domain-sync -n 20`.

Catatan: domain lewat Cloudflare harus **DNS only** (awan abu-abu). Domain berhenti dilayani kalau saklar OFF, server
disuspend, atau domain dihapus (maks. 1 menit, saat sinkron berikutnya).

## 5b. Website publik & paket (Rupiah)

| URL | Isi | File |
|---|---|---|
| `/` | Landing page publik (tanpa login) | `resources/views/xdpanel/site/landing.blade.php` |
| `/plans` | Katalog paket + tabel perbandingan | `resources/views/xdpanel/site/plans.blade.php` |
| `/dashboard` | Dashboard customer (React) — dulu di `/` | `resources/scripts/components/dashboard/*` |

- Layout, navbar, footer publik: `resources/views/xdpanel/site/layout.blade.php`; kartu paket: `partials/plan-card.blade.php`.
- CSS publik: `public/xdpanel/site.css` (pakai token `--xd-*`, cukup refresh).
- Route publik: `routes/xdpanel.php`, controller `app/XDPanel/Http/Controllers/SiteController.php`.
- Data paket ada di tabel **`platform_plans`** (harga Rupiah per bulan, RAM/disk dalam MB, CPU dalam % — 100 = 1 vCPU).
  **Kelola dari panel: Admin → Plans (`/admin/plans`)** — tambah, edit, hapus, naik/turun urutan,
  aktif/nonaktif (paket nonaktif disembunyikan dari website). File: `routes/xdpanel-admin.php`,
  `app/XDPanel/Http/Controllers/Admin/PlanController.php`, `app/XDPanel/Http/Requests/PlanFormRequest.php`,
  `resources/views/admin/xdpanel/plans/`.
  Nilai awal (untuk instalasi baru) ada di `database/Seeders/XDPanelPlanSeeder.php`; menjalankannya lagi
  akan menimpa paket dengan slug yang sama:
  ```powershell
  php artisan db:seed --class="Database\Seeders\XDPanelPlanSeeder" --force
  ```
  Kolom `features` (JSON array teks) untuk baris fitur tambahan, `featured` untuk badge "Rekomendasi", `is_active` untuk menyembunyikan paket.
- Tombol pesan: isi `XD_ORDER_URL` di `.env` (mis. link WhatsApp admin). Kalau kosong tombol tampil "Segera hadir"
  karena sistem order otomatis belum dibuat.
- Statistik di landing hanya dari database; item bernilai 0 disembunyikan.

## 5c. Langganan (paket per server) & suspend otomatis

- **1 server = 1 langganan**, tabel `platform_subscriptions` (tabel bawaan Pterodactyl tidak diubah).
  Nama, harga & periode paket disalin saat dipasang, jadi ubah harga/hapus paket di katalog tidak mengubah langganan berjalan.
- **Admin → Langganan (`/admin/subscriptions`)**: pasang/ubah paket, tanggal mulai & habis (atau tanpa batas),
  perpanjang 1–12 periode, lepas paket, filter Aktif / Segera habis / Kedaluwarsa / Tanpa paket.
  Spesifikasi server **tidak** diubah otomatis saat paket dipasang — atur di tab Build Configuration server.
- **Status**: Aktif · Segera habis (≤ 7 hari, `Subscription::EXPIRING_DAYS`) · Kedaluwarsa · Disuspend (kedaluwarsa) ·
  Menunggu aktif kembali (sudah diperpanjang tapi Wings belum bisa dihubungi).
- **Suspend otomatis**: command `php artisan xd:subscriptions:enforce`, dijadwalkan tiap 10 menit di `app/Console/Kernel.php`.
  Wajib cron di VPS: `* * * * * php /var/www/pterodactyl/artisan schedule:run`. Kalau Wings offline, server tidak berubah
  dan dicoba lagi di jadwal berikutnya. Suspend **manual oleh admin tidak pernah dibuka otomatis** (hanya yang disuspend sistem, ditandai `suspended_at`).
- **Untuk payment gateway nanti**: setelah pembayaran sukses cukup panggil
  `app(\Pterodactyl\XDPanel\Services\SubscriptionService::class)->renew($subscription, $jumlahPeriode)` —
  masa berlaku bertambah dan server yang disuspend sistem langsung diaktifkan kembali.
- **User**: halaman Akun Saya (`/account`) menampilkan profil, kartu paket per server (status, sisa hari, progress masa berlaku,
  spesifikasi) dan keamanan akun; dashboard menampilkan peringatan bila ada paket segera habis/kedaluwarsa.
  Data dari `GET /api/client/xd/subscriptions` — hanya server **milik** user (subuser tidak melihat info tagihan).
- File: `app/XDPanel/{Models/Subscription.php, Services/SubscriptionService.php, Console/EnforceSubscriptionsCommand.php}`,
  `app/XDPanel/Http/Controllers/{Admin/SubscriptionController.php, Client/AccountPlanController.php}`,
  `routes/xdpanel-client.php`, `resources/views/admin/xdpanel/subscriptions/`,
  `resources/scripts/components/dashboard/account/`, `resources/scripts/api/account/getSubscriptions.ts`.

## 5d. Layout & foto profil

**Navigasi tunggal.** Navbar atas + sub-navigasi lama sudah dihapus. Semua halaman user (dashboard, akun, server)
dibungkus `AppShell`: sidebar kiri berisi menu global (Dashboard, Paket & Harga, Panel Admin untuk admin) lalu
menu konteks (Akun atau Server). Di bawah `lg` (1024px) sidebar jadi drawer (tombol menu, tutup dengan Esc/klik
luar/pindah halaman). Tambah menu baru: isi `name` + `icon` di `routers/routes.ts` — otomatis muncul di sidebar.

**Palet.** Latar `#09090F`, panel `#101019`, kartu `#151520`, border `#292938`, aksen `#8B5CF6`/`#A78BFA`,
teks `#F8FAFC`/`#9494A8`. Semua solid (tanpa gradien/blur/glow) — ubah di `resources/xdpanel/tokens.json`.

**Foto profil (per user).**
- Upload di **Akun Saya**: JPG/PNG/WebP, maks. 2 MB, min. 64×64 px. Server membaca ulang gambar dengan GD,
  memotong persegi di tengah, lalu menyimpan **WebP 256×256** (metadata/EXIF ikut terbuang).
- Lokasi file: `storage/app/xdpanel/avatars/{uuid-user}.webp`. **Tidak ada migrasi database.**
- Disajikan lewat `GET /avatars/{uuid}?v=<waktu-ubah>` (wajib login). `?v=` berubah tiap upload, jadi cache
  browser tidak menampilkan foto lama.
- API: `POST /api/client/xd/avatar` (field `avatar`), `DELETE /api/client/xd/avatar`. Field `avatar_url`
  ditambahkan ke transformer user client (field `image` gravatar lama tetap ada demi kompatibilitas API, tapi UI
  tidak memakainya).
- Tanpa foto: placeholder **NO PROFILE** (siluet netral, bukan inisial, bukan gravatar).
- **Ganti gambar default resmi:** taruh file di `public/xdpanel/` lalu set `XD_DEFAULT_AVATAR=/xdpanel/nama-file.png`
  di `.env` (React & admin ikut). Atau timpa langsung `public/xdpanel/no-profile.svg`.
- Backup: ikutkan folder `storage/app/xdpanel/avatars` saat backup server.
**Bahasa.** Panel user (dashboard, akun, console, server) dan panel admin memakai **bahasa Inggris**. Bahasa
Indonesia hanya dipakai di website publik: landing page (`/`) dan Paket & Harga (`/plans`). Teks tagline/fitur paket
ditulis admin dan tampil di website, jadi boleh Indonesia. `Plan::periodLabel()` = Indonesia (website),
`Plan::periodLabel(true)` = Inggris (admin). `Subscription` (status, periode, tanggal) selalu Inggris.

**Lebar konten.** `elements/ContentContainer.tsx` tidak lagi punya `max-width: 1200px`; konten mengisi penuh area
di samping sidebar dengan padding 16px (HP) / 24px (tablet) / 32px (desktop lebar).

## 6. Build

```powershell
yarn install
$env:NODE_ENV='production'; .\node_modules\.bin\webpack.cmd --mode production
```

`yarn build:production` bawaan memakai perintah `find` (Linux) sehingga gagal di Windows; di Linux/CI
perintah itu jalan normal.

Jalankan lokal (Windows): `powershell -ExecutionPolicy Bypass -File .\start-local.ps1`

## 7. Upgrade saat Pterodactyl rilis versi baru

```powershell
git fetch upstream --tags
git checkout -b upgrade/v1.x.y
git merge v1.x.y          # tag rilis baru
```

File inti yang diubah XD (titik rawan konflik):

- `tailwind.config.js`
- `resources/views/templates/wrapper.blade.php`, `templates/auth/core.blade.php`, `templates/base/core.blade.php`
- `resources/views/layouts/admin.blade.php`, `resources/views/admin/index.blade.php`
- `app/Http/ViewComposers/AssetComposer.php`, `resources/scripts/state/settings.ts`
- `resources/scripts/assets/css/GlobalStylesheet.ts`
- `resources/scripts/components/NavigationBar.tsx`, `auth/LoginFormContainer.tsx`, `dashboard/DashboardContainer.tsx`
- `resources/scripts/components/elements/{Input,Label,GreyRowBox,ContentBox,TitledGreyBox,SubNavigation,PageContentBlock}.tsx`
- `routes/base.php` (dashboard `/` → `/dashboard`), `app/Providers/RouteServiceProvider.php` (daftar `routes/xdpanel.php` & `routes/xdpanel-admin.php`)
- `resources/views/layouts/admin.blade.php` (menu Plans, `admin.js`), komponen React `elements/{Button,Modal,Select,Switch}.tsx`,
  `elements/button/style.module.css`, `server/console/{StatBlock.tsx,style.module.css}`
- `app/Http/Controllers/Auth/AbstractLoginController.php` (redirect setelah login → `/dashboard`)
- `resources/scripts/routers/DashboardRouter.tsx`, `auth/LoginContainer.tsx`, `auth/LoginCheckpointContainer.tsx`, `auth/ResetPasswordContainer.tsx`
- **reCAPTCHA dihapus total:** `routes/auth.php`, `app/Http/Kernel.php`, `app/Providers/SettingsServiceProvider.php`,
  `Admin/Settings/AdvancedController.php` + `AdvancedSettingsFormRequest.php` + view `admin/settings/advanced.blade.php`,
  `auth/ForgotPasswordContainer.tsx`, `api/auth/{login,requestPasswordResetEmail}.ts`; file `VerifyReCaptcha.php`,
  `config/recaptcha.php` dan paket npm `reaptcha` dihapus. Saat merge upstream, buang lagi perubahan reCAPTCHA yang masuk.
- Teks branding: `config/{app,mail}.php` (default nama "XD Panel"), `resources/lang/en/strings.php`,
  `app/Notifications/MailTested.php`, `admin/settings/*`, `admin/nests/*`, `admin/servers/index.blade.php`,
  `server/console/Console.tsx` (prompt `container@xdpanel~`)

Semua file lain milik XD ada di folder terpisah (`xdpanel/`, `XDPanel/`, `xdpanel-eggs/`) sehingga tidak bentrok.
Setelah merge: `composer install`, `yarn install`, `php artisan migrate --force`, build ulang, tes manual.

## 8. Lisensi

`LICENSE.md` dan copyright Pterodactyl Software **tidak boleh dihapus** (syarat MIT) — file itu tetap ikut di repo.
Tulisan "Powered by Pterodactyl" di UI sudah dihapus (MIT tidak mewajibkan atribusi di tampilan). Namespace PHP
`Pterodactyl\`, key config `pterodactyl.*` dan env `PTERODACTYL_*` sengaja tidak diganti: tidak terlihat user dan
mengganti semuanya akan merusak jalur upgrade dari upstream.
