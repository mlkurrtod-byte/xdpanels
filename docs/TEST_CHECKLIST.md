# XD Panel — Checklist Tes

Status: ✅ lulus · ❌ gagal · ⏳ belum dites · 🚫 tidak bisa dites di lokal Windows (butuh Wings/VPS)

Lingkungan lokal: Windows, PHP 8.3 `php -S`, MariaDB, `QUEUE_CONNECTION=sync`, **tanpa Wings/Docker/Redis/cron**.
Tanggal tes terakhir: 2026-12-09.

## A. Auth & akun
| Item | Status | Bukti / catatan |
|---|---|---|
| Login (tanpa reCAPTCHA) | ✅ | `POST /auth/login` → 200 `complete:true`, redirect `/dashboard` |
| Registrasi | — | Tidak ada di Pterodactyl (user dibuat admin). Belum dibuat. |
| Logout | ✅ | 204, lalu `/api/client/account` → 401. (Dulu 500 karena username demo `1` tidak valid; sudah diganti ke `admin`.) |
| Login dengan username `admin` | ✅ | 200 `complete=true` |
| 2FA setup (QR) | ✅ | 200, otpauth URL dibuat |
| Ganti email | ✅ | 204, email berubah, lalu dikembalikan; password salah → 400 |
| Ganti password (validasi) | ✅ | Password lama salah → 400; password baru < 8 karakter → 422. Penggantian sungguhan tidak dijalankan agar password demo tetap |
| Lupa password | ⏳ | `MAIL_MAILER=log` — cek isi email di `storage/logs` |
| API key akun (buat/hapus) | ✅ | 200 / 204 |

## B. Landing & Plans
| Item | Status | Bukti / catatan |
|---|---|---|
| Landing, /plans, CTA, link dashboard | ✅ | Dicek di browser desktop & mobile |
| /admin/plans tambah | ✅ | "Paket XD Test berhasil dibuat." |
| Validasi (slug ganda, slug salah, harga negatif, RAM < 128) | ✅ | Pesan error muncul, data tidak tersimpan |
| Edit | ✅ | Harga 15.000 tampil `Rp15.000` di /plans |
| Nonaktif → hilang dari /plans; aktif → muncul lagi | ✅ | |
| Urutan naik/turun | ✅ | Urutan di admin = urutan di website; arah tak valid → 404 |
| Hapus (dengan konfirmasi SweetAlert) | ✅ | |

## B2. Langganan & suspend otomatis
| Item | Status | Bukti / catatan |
|---|---|---|
| Kedaluwarsa + Wings offline → server tidak berubah, dicoba lagi | ✅ | `enforce`: gagal 1, server tetap jalan |
| Kedaluwarsa + Wings ok → suspend otomatis | ✅ | Simulasi Wings palsu: `disuspend: 1`; dijalankan ulang tidak dobel |
| Perpanjang → server aktif kembali | ✅ | `renew` → status aktif, server jalan |
| Suspend manual admin tidak dibuka otomatis | ✅ | Setelah renew server tetap SUSPENDED |
| Admin: validasi (tanggal habis < mulai, paket tidak ada) | ✅ | Pesan error, data tidak tersimpan |
| Admin: simpan, tanpa batas waktu, tanggal lewat saat Wings offline | ✅ | Peringatan "Wings tidak bisa dihubungi…" |
| Admin: perpanjang dari UI saat Wings offline | ✅ | Masa berlaku bertambah, status "Menunggu aktif kembali" |
| Admin: filter status & jumlah | ✅ | |
| API Akun Saya hanya server milik sendiri | ✅ | admin melihat 2 server miliknya, bukan milik `budi` |
| Akun Saya & peringatan dashboard (desktop + 390px) | ✅ | Tanpa overflow; screenshot di `docs/ui-review/after/` |
| Suspend nyata lewat Wings + cron | 🚫 | Dites di VPS |

## B3. Shop & CekPay
| Item | Status | Bukti / catatan |
|---|---|---|
| Migrasi `platform_orders`, `platform_shop_settings`, kolom plan egg/node | ✅ | `php artisan migrate` 2026_12_12 |
| Admin → Shop settings (CekPay key, default egg/location, enable) | ⏳ | Uji simpan + test connection dengan `pk_test_*` |
| Guest order `/order/{slug}` + cek username AJAX | ⏳ | Butuh shop enabled |
| Invoice: metode bayar, `expected_amount`, poll status | ⏳ | Butuh CekPay test |
| Webhook `POST /api/webhooks/cekpay` | ⏳ | Daftar URL di dashboard CekPay |
| Provision setelah PAID (user + server + subscription) | 🚫 | Butuh Wings + egg/node di plan |
| User login → `/shop` React + redirect invoice | ⏳ | Build frontend |
| Admin → Shop orders + retry provision | ⏳ | |

## C. Admin
| Item | Status | Bukti / catatan |
|---|---|---|
| Location create (modal) | ✅ | Sebelumnya **rusak**: modal tertutup backdrop, tombol tak bisa diklik. Sudah diperbaiki. |
| Node create | ✅ | FQDN harus bisa di-resolve (dipakai `127.0.0.1`) |
| Allocation create | ✅ | 11 port |
| User create | ✅ | `budi` |
| Mount create | ✅ | |
| Database host create | ✅ | Koneksi ke MariaDB diuji oleh service |
| Nests/Eggs (lihat, import modal, script editor) | ✅ | Hanya nest "XD Panel Apps" (5 egg); nest bawaan dihapus setelah 3 server demo dipindah |
| Server create dari admin | 🚫 | Butuh Wings (panel memanggil daemon saat create) |
| Server edit build/startup (tampilan) | ✅ | Pakai record server demo |
| Suspend / reinstall / delete server | 🚫 | Memanggil Wings |
| Settings simpan | ⏳ | Lokal `APP_ENVIRONMENT_ONLY=true` → settings dibaca dari `.env` |

## D. Sisi user (server demo `d8910f62`)
| Item | Status | Bukti / catatan |
|---|---|---|
| Database: buat dari panel | ✅ | DB `s1_mcdata` benar-benar dibuat di MariaDB |
| Schedule: buat, tambah task, edit, hapus | ✅ | 200/200/200/204 |
| Subuser: tambah, daftar, hapus | ✅ | 200/1/204 |
| Startup variable | ✅ | `MINECRAFT_VERSION` → `1.21.4` |
| Rename server | ✅ | 204 |
| Network (daftar allocation) | ✅ | |
| Activity log | ✅ | 7 entri |
| Console websocket, power, file manager, backup, resource | 🚫 | 504 "Could not establish a connection" — benar, Wings tidak ada |
| Create server dari plan (order) | ⏳ | Shop: `/order/{slug}`, invoice CekPay, provision setelah PAID — uji penuh butuh Wings + kunci `pk_test_*` |

## D2. Layout baru & foto profil (UI rebuild)
| Item | Status | Bukti / catatan |
|---|---|---|
| Satu navigasi (sidebar) di dashboard/akun/server | ✅ | `document.querySelectorAll('nav').length == 1` |
| Drawer mobile (390px) buka/tutup + Esc | ✅ | Screenshot; link tersembunyi setelah Esc |
| Tanpa overflow 390px: akun, dashboard, console, files, databases, schedules, network, startup, settings | ✅ | `scrollWidth == 390` |
| Header console (nama, status, identifier·node, deskripsi, tombol power) | ✅ | Desktop & mobile |
| Upload foto + pratinjau sebelum simpan | ✅ | PNG 400×300 → WebP 256px, tampil di navbar & kartu profil |
| Tolak file palsu (teks berekstensi .png) / SVG / > 2 MB / < 64px | ✅ | 422 dengan pesan Indonesia |
| Foto tetap ada setelah logout → login | ✅ | `PterodactylUser.avatar_url` terisi |
| Foto terpisah per user | ✅ | Subuser `budi` tetap `avatar_url: null` → NO PROFILE |
| Foto tampil di log aktivitas & admin Users / navbar admin | ✅ | 13 gambar di activity, admin tanpa gravatar |
| `/avatars/{uuid}` tanpa login | ✅ | 302 ke `/auth/login` |
| Hapus foto (dialog konfirmasi) | ✅ | File terhapus dari disk, UI kembali NO PROFILE |
| Subuser dengan permission terbatas: menu sidebar ikut tersaring | ⏳ | Logika sama dengan `<Can matchAny>`; belum dites login sebagai subuser |
## D3. Bahasa Inggris & layout full-width
| Item | Status | Bukti / catatan |
|---|---|---|
| Dashboard, Account, Console tanpa teks Indonesia | ✅ | `get_page_text` di /dashboard & /account |
| Admin Plans / Subscriptions / form langganan & paket berbahasa Inggris | ✅ | Semua 200; header & isi diperiksa |
| `/plans` (website publik) tetap Indonesia | ✅ | "Pilih paket sesuai kebutuhan" |
| Konten mengisi lebar (1600px) | ✅ | Kartu console 288–1552px di area main 256–1584px (padding 32px) |
| Tanpa overflow 390px | ✅ | `scrollWidth == 390` di console |

## D4. Egg, logo runtime & halaman dalam server
| Item | Status | Bukti / catatan |
|---|---|---|
| Hanya nest "XD Panel Apps" | ✅ | Nest 1–4 + egg-nya dihapus; backup SQL diambil dulu |
| Server demo dipindah dari egg Paper | ✅ | `8d2c89ff` → NodeJS, `d8910f62` → Python (nama `demo-python-api`), `011ab97d` → Bun (`demo-bun-app`) |
| Pilihan image NodeJS 26 → 18 | ✅ | Dropdown Startup: Node.js 26 (LTS), 25, 24 (LTS), 23, 22 (LTS), 20, 18 |
| Tag image ada di ghcr | ✅ | HEAD manifest 200 untuk nodejs_18…26, python_3.14 |
| Logo asli di `/` dan `/plans` | ✅ | 5 logo (`has-logo`), 0 teks "Minecraft" |
| Header + empty state baru: Files, Databases, Schedules, Backups, Users, Network, Startup, Settings, Activity | ✅ | Screenshot desktop 1440px |
| Tanpa overflow 390px di halaman di atas | ✅ | `scrollWidth == 390` |
| Install/start egg baru sungguhan | 🚫 | Butuh Wings |
| Logo runtime terbaca jelas (bukan 15px) | ✅ | SVG 25.5px di tile 46px (sebelumnya 15px karena padding) |
| Logo runtime di dashboard & header console | ✅ | demo-bot-wa = Node, demo-bun-app = Bun; `/api/client?include=egg` mengembalikan nama egg |
| Tanpa overflow 390px (console, dashboard, plans) | ✅ | `scrollWidth == 390` |

## D5. Nest per runtime, Minecraft, Web Hosting, custom domain
| Item | Status | Bukti / catatan |
|---|---|---|
| Nest terpisah per runtime (menggantikan "XD Panel Apps") | ✅ | Bun, Golang, Lavalink, Minecraft (13 egg), NodeJS, Python, Web Hosting — total 20 egg; seeder dijalankan 2x tidak dobel |
| Server demo ikut pindah nest | ✅ | `8d2c89ff` → NodeJS, `d8910f62` → Python, `011ab97d` → Bun |
| Script install/startup egg valid | ✅ | `bash -n` lulus untuk semua egg |
| Install/start egg Minecraft & Web Hosting sungguhan | 🚫 | Butuh Wings + Docker |
| Port PowerNukkitX (`pnx.yml`) & port awal Velocity | ⏳ | Belum terbukti tanpa Wings |
| Logo Minecraft/PHP/HTML5 di `/` dan `/plans` | ✅ | 20 logo, 0 fallback huruf |
| API domain: default OFF, tambah saat OFF ditolak, limit, validasi (wildcard/IP/host panel), normalisasi URL | ✅ | 22 skenario lewat HTTP kernel (route + middleware asli) |
| Cek DNS sungguhan (`dns_get_record`) | ✅ | A record terdeteksi, TXT belum ada → pesan jelas |
| Izin subuser `domain.*` | ✅ | tanpa izin 403; read-only bisa lihat, tidak bisa tambah/saklar; update bisa saklar |
| User lain tanpa akses | ✅ | 404 |
| API node: token salah 403, hanya domain terverifikasi + saklar ON + server tidak suspend | ✅ | Verifikasi TXT **disimulasikan** (update DB) karena tidak bisa bikin record DNS di lokal |
| Laporan SSL dari agen → status Active | ✅ | `ssl_active` = true |
| Admin: override limit, saklar, hapus domain; non-admin ditolak | ✅ | limit: override 5 → kosong → kembali ke nilai paket |
| Field "Custom domains" di form paket + baris di `/plans` | ✅ | `/` dan `/plans` 200 |
| Halaman Domains React (list, form, detail) | ⏳ | tsc/eslint/webpack lulus; cek visual desktop & 390px menunggu login di browser |
| Agen Caddy di node sungguhan (sertifikat Let's Encrypt) | 🚫 | Butuh node Linux publik + domain asli; `bash -n` lulus |

## E. Teknis
| Item | Status | Bukti / catatan |
|---|---|---|
| `tsc --noEmit` | ✅ | exit 0 |
| Build produksi (webpack) | ✅ | "compiled successfully"; `yarn build:production` gagal di Windows karena `find` (lihat CUSTOMIZATION.md) |
| Responsive admin (390px) | ✅ | `scrollWidth == innerWidth` di 6 halaman; tabel scroll di dalam kartu |
| Responsive user (390px) | ✅ | dashboard & console |
| `migrate:fresh --seed` | ⏳ | Merusak data lokal — jalankan di DB terpisah / VPS |
| `php artisan test` | ⏳ | PHPUnit tidak terpasang (vendor tanpa paket dev). `php -l` semua file PHP baru OK |
| `jest` | ✅ | 4 suite, 46 test lulus |
| `eslint` | ✅ | 0 error, 0 warning (dengan `endOfLine: auto`) |
| Queue worker & cron | 🚫 | Lokal pakai `sync`; dites di VPS |

## F. Wings & installer test
| Item | Status | Bukti / catatan |
|---|---|---|
| `install/test.sh` health gate (curl `/api/system` HTTP 200) | ⏳ | Skrip exit 1 bila Wings tidak healthy; verifikasi di VPS setelah push |
| `install/wings.sh` install-only (tanpa auto configure) | ⏳ | Default `XD_WINGS_CONFIGURE=0`; configure manual / `XD_WINGS_CONFIGURE=1` |
| UFW aturan port otomatis (`install/xd-ports.sh`) | ⏳ | Panel + Wings + allocation bila `XD_OPEN_ALLOC_PORTS=1` |
| Hati hijau Admin → Nodes (browser → `:8080`) | ⏳ | Butuh Wings jalan + token sinkron + port 8080 provider terbuka |
