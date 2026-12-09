# Audit & Rencana Pengembangan — Pterodactyl → Cloud Hosting Platform

> Status: **PHASE 1–5 (audit & planning)**. Belum ada perubahan source code.
> Basis: Pterodactyl Panel **v1.15.3** (commit `8fd1225`), di `C:\Users\Administrator\PteroPanel`.
> Tanda: ✅ = sudah dicek langsung di kode · ⚠️ = perlu diverifikasi (mis. butuh Wings yang jalan).

## Keputusan yang sudah diambil (2026-12-09)

- **Fokus Container saja.** VPS KVM tidak dikerjakan; kategori produk = runtime dari Egg.
- **Brand:** XD Panel, logo ungu futuristik (lihat `config/xdpanel.php`).
- **Referensi visual:** gambar Yupra (order form, pricing card) untuk public site/order; dashboard ungu glass untuk admin & customer dashboard.
- **Egg wajib:** NodeJS, Bun, Python, Golang, Lavalink → sudah dibuat (nest "XD Panel Apps").
- Milestone 1 (foundation & design system) **selesai**: lihat `CUSTOMIZATION.md`.
- Belum diputuskan: rewrite admin ke React vs restyle (sementara: restyle), URL `/` untuk landing, provisioning internal vs HTTP API, field username di order.

---

## A. Analisis Sistem Saat Ini

### A1. Stack (✅ dari `composer.json` / `package.json`)

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel **12**, PHP 8.2–8.3, Sanctum 4, Fractal (transformer API), spatie/query-builder |
| Database | MySQL/MariaDB (195 migrasi), cache/session `file`, queue `redis` (lokal: `sync`) |
| Frontend user | React **16.14**, TypeScript 5.1, react-router-dom **v5**, easy-peasy 4 (state), SWR 0.2, Formik + Yup 0.29, styled-components 5 + **twin.macro** + Tailwind 3, chart.js 3, xterm 4, i18next |
| Frontend admin | **Blade + AdminLTE (Bootstrap 3) + jQuery**, aset di `public/themes/pterodactyl/` |
| Build | Webpack 5 (`webpack.config.js`), output ke `public/assets/` + `manifest.json` |
| Daemon | **Wings** (Go, Linux + Docker) — dipanggil lewat `app/Repositories/Wings/*` |
| Test | 81 file test PHPUnit di `tests/` |

### A2. Routing (✅ `app/Providers/RouteServiceProvider.php`)

| Prefix | File | Middleware | Isi |
|---|---|---|---|
| `/` | `routes/base.php` | `auth.session`, 2FA | `/`, `/account`, dan **catch-all `/{react}`** → `IndexController@index` → Blade `templates/base/core` → React |
| `/auth` | `routes/auth.php` | `guest` | login, lupa password, reset → React (`AuthenticationRouter`) |
| `/admin` | `routes/admin.php` | auth + `AdminAuthenticate` | Seluruh admin (Blade, server-rendered) |
| `/api/client` | `routes/api-client.php` | `client-api` | 62 endpoint: server, console token, files, db, schedules, backups, network, startup, settings, subuser, akun |
| `/api/application` | `routes/api-application.php` | `application-api` | Users, Nodes, Allocations, Locations, Servers, Server DB, Nests/Eggs (read-only untuk nest/egg) |
| `/api/remote` | `routes/api-remote.php` | `daemon` | Dipakai Wings |

**Temuan penting:** semua halaman di `routes/base.php` (termasuk `/`) **wajib login**. Halaman publik (`/`, `/plans`, `/order`) tidak bisa sekadar ditambah di React — butuh route Laravel baru di luar grup `auth.session`.

### A3. Frontend React (✅ `resources/scripts/`)

- `components/App.tsx` — router utama: `/auth/*`, `/server/:id/*`, `/` (dashboard). Data user & site config disuntik dari Blade via `window.PterodactylUser` / `window.SiteConfiguration`.
- `routers/routes.ts` — daftar menu akun (`/account`, `/api`, `/ssh`, `/activity`) dan menu server (Console, Files, Databases, Schedules, Users, Backups, Network, Startup, Settings, Activity) lengkap dengan permission.
- `components/elements/*` — komponen dasar (Button, Dialog, Dropdown, Input, Table, Tooltip, dll). Ada **dua generasi** komponen (mis. `Button.tsx` lama dan `button/Button.tsx` baru).
- `api/*` — 70 file pemanggil Client API.
- Theme: `tailwind.config.js` (palet `gray`, font `IBM Plex Sans`), `assets/css/GlobalStylesheet.ts`, `theme.ts`.

### A4. Admin (✅ `resources/views/admin/`, 40 file Blade)

Overview, API keys, Databases, Locations, Mounts, Nests, Eggs (view/variables/scripts), Nodes (index/settings/configuration/allocation/servers), Servers (details/build/startup/database/mounts/manage/delete), Settings (general/mail/advanced), Users. Layout di `resources/views/layouts/admin.blade.php`.

### A5. Data monitoring yang tersedia (✅ / ⚠️)

| Data | Sumber | Status |
|---|---|---|
| Versi Wings, OS, arsitektur, kernel, jumlah CPU | `GET /api/system` Wings → `Admin\Nodes\SystemInformationController` | ✅ ada, **statis** (bukan pemakaian) |
| Pemakaian CPU/RAM/disk/network **per server** + state (running/offline) | Wings `GET /api/servers/{uuid}` → Client API `/api/client/servers/{id}/resources` | ✅ ada, real-time per server |
| Daftar semua server di 1 node + utilisasi dalam 1 call | Wings `GET /api/servers` | ⚠️ ada di Wings, **belum dibungkus** di Panel — perlu verifikasi versi Wings |
| Kapasitas node | Kolom `nodes.memory`, `nodes.disk`, `*_overallocate` | ✅ — **tidak ada kolom kapasitas CPU node** |
| Alokasi terpakai/total | tabel `allocations` | ✅ |
| Status server di DB | `servers.status`: `installing`, `install_failed`, `reinstall_failed`, `suspended`, `restoring_backup`, `null` (= terpasang) | ✅ — **running/stopped tidak disimpan di DB**, hanya dari Wings |
| CPU/RAM/disk/network **host** (load average, traffic, history) | — | ❌ **tidak ada** di Panel maupun Wings → butuh collector terpisah |
| Activity log user/server | `activity_logs` (58 event di 24 file: auth, akun, file, backup, power, dll) | ✅ |
| Audit aksi **admin** (buat/hapus server/user/node via admin) | — | ❌ controller Admin **tidak mencatat activity** → perlu ditambah |

### A6. Keterbatasan & Technical Debt

1. **Dua stack UI terpisah**: React (user) vs Blade/AdminLTE/jQuery/Bootstrap 3 (admin). Redesign admin "total" = menulis ulang 40 halaman.
2. **Dependensi frontend tua**: React 16, react-router 5, SWR 0.2, `react-hot-loader`, Yup 0.29. Upgrade besar = risiko konflik dengan upstream.
3. **Campuran 3 cara styling**: styled-components, twin.macro, CSS modules, Tailwind class.
4. **Tidak ada registrasi publik**, sistem saldo/koin, paket, order, atau billing.
5. **Pterodactyl = container (Docker), bukan VM.** Paket "VPS KVM" **tidak bisa** diprovisioning oleh Pterodactyl (butuh Proxmox/Virtualizor/dll).
6. Script `clean` di `package.json` hanya jalan di Linux (`find`).
7. Lingkungan lokal Windows tidak punya Wings → console, files, power, statistik **tidak bisa dites end-to-end** di lokal.

---

## B. Usulan Arsitektur Platform

### B1. Prinsip
- **Modul tambahan, bukan rewrite.** Semua kode baru di namespace terpisah (`app/Platform/...`, `resources/scripts/platform/...`, `routes/platform.php`, migrasi berprefix `platform_`). Kode inti Pterodactyl disentuh seminimal mungkin → upgrade dari `upstream` tetap mudah.
- **Provisioning lewat service internal yang sama dengan Application API.** Controller `Api\Application\Servers\ServerController@store` memanggil `ServerCreationService` (dengan `DeploymentObject` + `external_id`). Karena portal ada di aplikasi Laravel yang sama, memanggil service ini langsung = logika identik dengan Application API, **tanpa API key sama sekali** (tidak ada kunci yang bisa bocor). Opsi HTTP Application API tetap disiapkan lewat interface jika portal dipisah ke aplikasi lain.

### B2. Diagram sistem

```mermaid
flowchart LR
  subgraph Browser
    P[Public site\n/ /plans /order]
    C[Customer dashboard\nReact]
    A[Admin\nBlade/React]
  end
  subgraph Laravel["Laravel (Pterodactyl + modul Platform)"]
    PR[routes/platform.php\nPublic + Order API]
    CL[/api/client\nbawaan/]
    AD[/admin\nbawaan + halaman baru/]
    PS[Platform services\nPlans, Orders, Wallet,\nUsername, Provisioner]
    SC[ServerCreationService\nbawaan]
    MON[Monitoring service\n+ cache/snapshot]
    Q[(Queue worker)]
  end
  DB[(MariaDB)]
  W[Wings di tiap node]
  COL[Collector read-only\nnode_exporter / agent]

  P --> PR --> PS
  C --> CL --> W
  C --> PR
  A --> AD --> MON
  PS --> Q --> SC --> W
  PS --> DB
  SC --> DB
  MON --> W
  MON --> COL
  MON --> DB
```

### B3. Modul baru

| Modul | Tanggung jawab |
|---|---|
| **Catalog** | Kategori, Plan, kelayakan Egg/Node/Location, stok, featured |
| **Wallet** | Saldo koin per user, ledger transaksi (append-only) |
| **Orders** | Order + state machine (`draft → validated → paid/reserved → provisioning → active / failed`) + idempotency key |
| **Provisioner** | Job antrian yang memanggil `ServerCreationService`, retry, rollback saldo saat gagal |
| **Accounts** | Registrasi publik, cek username real-time + saran |
| **Monitoring** | Agregasi data Wings + collector, snapshot berkala untuk grafik histori |
| **Audit** | Log aksi admin & provisioning (memakai `activity_logs` bawaan + event baru) |
| **Payments (kerangka saja)** | `PaymentProviderInterface`, tabel transaksi, endpoint webhook — **tanpa provider aktif** |

### B4. Struktur database baru (usulan, belum dibuat)

```
platform_categories   (id, slug, name, type[container|vps], sort, is_active)
platform_plans        (id, category_id, slug, name, description, price, billing_period,
                       memory_mb, cpu_percent, disk_mb, swap_mb, io, network_label,
                       databases, backups, allocations, featured, is_active, stock nullable,
                       created_at, updated_at)
platform_plan_eggs    (plan_id, egg_id)
platform_plan_nodes   (plan_id, node_id)          -- kalau kosong: pakai location
platform_plan_locations (plan_id, location_id)
platform_wallets      (user_id PK, balance BIGINT, updated_at)
platform_ledger       (id, user_id, amount (+/-), type, reference_type, reference_id,
                       balance_after, created_at)              -- append-only
platform_orders       (id, uuid, user_id, plan_id, egg_id, location_id, node_id nullable,
                       server_name, server_description, term_months, total_price,
                       status, idempotency_key UNIQUE, server_id nullable,
                       failure_reason, provisioned_at, created_at, updated_at)
platform_payments     (id, order_id, provider, provider_ref, amount, status,
                       payload_hash, created_at, updated_at)   -- disiapkan, belum dipakai
platform_metric_snapshots (id, node_id nullable, scope, cpu, mem_used, mem_total,
                       disk_used, disk_total, net_rx, net_tx, servers_running, captured_at)
```

Server hasil order ditandai `servers.external_id = "order:<order-uuid>"` (kolom ini **unik** ✅) → mencegah server ganda walau request diulang.

### B5. Alur provisioning

```mermaid
sequenceDiagram
  participant U as Customer
  participant O as OrderController
  participant W as Wallet
  participant J as ProvisionServerJob
  participant S as ServerCreationService
  participant WG as Wings
  U->>O: POST /order (Idempotency-Key)
  O->>O: Validasi plan, egg, lokasi, username, kapasitas node
  O->>W: Kurangi saldo (DB transaction + row lock)
  O->>O: status = reserved
  O->>J: dispatch
  J->>S: handle(data, DeploymentObject, external_id=order:uuid)
  S->>WG: create server
  alt sukses
    J->>O: status = active, server_id
  else gagal (timeout / tidak ada alokasi)
    J->>J: retry (backoff)
    J->>W: refund jika gagal final
    J->>O: status = failed + alasan
  end
  U->>O: GET /order/{uuid} (polling status)
```

Order **tidak pernah** dinyatakan berhasil sebelum `ServerCreationService` sukses.

---

## C. Spesifikasi Redesign UI/UX

### C1. Design system (token global)

Satu sumber token: `resources/scripts/platform/theme/tokens.ts` → dipakai oleh `tailwind.config.js` (React) **dan** di-export ke CSS variables (`public/themes/platform/tokens.css`) supaya admin Blade ikut konsisten.

| Token | Public site (rasa "Yupra") | Dashboard/Admin |
|---|---|---|
| `bg.base` | charcoal ~`#0b0d10` | charcoal ~`#0f1015` |
| `bg.surface` | `#12151a` | glass `rgba(255,255,255,0.04)` + blur |
| `border` | `rgba(255,255,255,0.08)` | `rgba(255,255,255,0.08)` |
| `accent` | cyan/turquoise | purple neon |
| `success/warning/danger/info` | sama di semua area |
| Radius | `sm 6px · md 10px · lg 16px · xl 24px` |
| Spacing | skala 4px (Tailwind default) |
| Font | **(perlu keputusan)** mis. Inter / Plus Jakarta Sans + mono JetBrains Mono |
| Shadow | `sm`, `md`, `glow-accent` (glow halus untuk indikator) |

> Nilai warna di atas **draft** — finalnya menunggu gambar referensi (belum terlampir di chat).

Komponen yang distandarkan (satu versi saja): Button (primary/secondary/ghost/danger, size sm/md/lg, loading), Input/Select/Textarea/Switch/Checkbox, Modal/Dialog, Dropdown, Navbar/Sidebar, Table (sort, empty, loading skeleton), Card/StatCard/ChartCard, StatusBadge (running/offline/installing/suspended/failed), Toast/Alert, EmptyState, ErrorState, Skeleton.

### C2. Sitemap

```
PUBLIC (tanpa login)
/                 Landing
/plans            Katalog (filter kategori)
/plans/{category} Katalog per kategori
/order/{plan}     Order (wajib login di langkah konfirmasi)
/register         Registrasi
/auth/login       Login (bawaan, di-restyle)

CUSTOMER (login)
/dashboard        Overview (server, saldo, aktivitas, order terbaru)
/servers          Daftar server  (alias dari dashboard bawaan)
/server/:id/*     Manajemen server bawaan (Console, Files, ...) — di-restyle
/account/*        Akun bawaan (+ tab Billing)
/billing          Saldo & riwayat transaksi
/orders           Riwayat order + status provisioning

ADMIN
/admin            Overview monitoring (baru)
/admin/nodes ...  bawaan (restyle) + panel statistik
/admin/servers .. bawaan (restyle) + filter status
/admin/users ...  bawaan (restyle)
/admin/plans      BARU
/admin/orders     BARU
/admin/transactions BARU
/admin/activities BARU
(+ databases, locations, mounts, nests, api, settings bawaan)
```

**Konflik `/`:** sekarang `/` = dashboard user. Usulan: `/` jadi landing; user yang sudah login diarahkan ke `/dashboard`. Link lama tetap jalan karena `/server/:id` & `/account` tidak berubah. → **perlu keputusan** (lihat bagian J).

### C3. Layout per halaman (ringkas)

- **Landing:** navbar (logo, Container Server, VPS*, Pricing, Docs, Support, ID/EN, Login, Order Now) → hero + preview dashboard → statistik nyata (jumlah server aktif, node, lokasi dari DB; uptime/network **hanya jika** ada sumber data) → teknologi (diambil dari daftar Egg/Nest yang aktif) → infrastruktur (teks yang diisi admin) → 3 paket featured → CTA `/plans` → footer.
- **Plans:** tab kategori, kartu paket dari backend, toggle bandingkan (tabel), badge featured, status stok.
- **Order:** stepper 4 langkah (Konfigurasi → Validasi → Ringkasan → Konfirmasi), panel ringkasan sticky di kanan (desktop) / di bawah (mobile).
- **Customer dashboard:** 4 StatCard (total/running/stopped/suspended), kartu saldo, tabel server, aktivitas & order terbaru.
- **Server page:** layout bawaan dipertahankan (sub-nav dari `routes.ts`), hanya diganti visual: sidebar kiri di desktop, tab scroll di mobile.
- **Admin overview:** lihat bagian D.

### C4. Responsive
- Desktop ≥1280: sidebar tetap, grid 3–4 kolom, grafik detail.
- Tablet 768–1279: sidebar collapsible (ikon), grid 2 kolom, tabel → kolom prioritas.
- Mobile <768: bottom/top drawer nav, kartu bertumpuk, tabel → list card, tombol power jadi action bar sticky, grafik disederhanakan (sparkline).

---

## D. Spesifikasi Monitoring Admin

| Widget | Sumber data | Catatan |
|---|---|---|
| CPU cores per node | Wings `/api/system` | ✅ tersedia |
| CPU/RAM/disk/network **host** + load average + histori | **Collector** (rekomendasi: `node_exporter` di tiap node, dibaca Panel lewat HTTPS + token/IP allowlist; atau agent kecil read-only) | ❌ tidak ada bawaan → tampilkan "Collector belum terpasang", **bukan angka palsu** |
| Total RAM/disk teralokasi vs kapasitas per node | DB (`nodes`, `SUM(servers.memory/disk)`) | ✅ |
| Pemakaian real per server & per node | Wings `/api/servers` (1 call per node) | ⚠️ verifikasi versi Wings |
| Jumlah server: total / installing / suspended / failed / transferring | DB (`servers.status`, `server_transfers`) | ✅ |
| Running / stopped | Wings (state) | ⚠️ butuh Wings online; di-cache 15–30 dtk |
| Growth server / user | DB (`created_at`) | ✅ |
| Alokasi terpakai per node | DB (`allocations.server_id`) | ✅ |
| Aktivitas terbaru | `activity_logs` + event admin/provisioning baru | ⚠️ admin action belum tercatat |
| Health: database | query `SELECT 1` | ✅ bisa dicek |
| Health: queue/worker | heartbeat job terjadwal → timestamp | perlu dibuat |
| Health: Wings per node | `/api/system` dengan timeout 3–5 dtk | ✅ |
| Health: API | hit endpoint internal | perlu dibuat |
| Kontrol: range waktu, refresh, auto-refresh | snapshot `platform_metric_snapshots` (scheduler tiap 1–5 menit) | baru |

Setiap status sehat hanya ditampilkan jika cek benar-benar dijalankan; kalau belum/timeout → "Unknown".

---

## E. Sistem Hosting Customer

1. **Registrasi**: bawaan tidak ada → buat `RegisterController` memakai `UserCreationService` bawaan (validasi & hashing tetap sama), + rate limit + reCAPTCHA/turnstile + verifikasi email (opsional).
2. **Plans**: dikelola admin di `/admin/plans`, dibaca publik via `GET /api/platform/plans` (tanpa data sensitif).
3. **Order**: form sesuai tipe kategori; Egg list difilter dari `platform_plan_eggs`; lokasi dari plan; node dipilih otomatis lewat `FindViableNodesService` bawaan (cek sisa RAM/disk ✅).
4. **Username**:
   - Aturan bawaan (✅ `app/Rules/Username.php`): huruf kecil, `^[a-z0-9]([\w\.-]+)[a-z0-9]$` → min 3 karakter; disimpan lowercase (✅ `User::setUsernameAttribute`), unik di `users.username`.
   - Endpoint `GET /api/platform/username/check?u=` (rate-limited) → `{available, normalized, reason, suggestions[]}`.
   - Generator: `nama+x`, `nama_angka`, `nama+angka acak`, `nama+dev/cloud/id`, dipotong ≤ 20 char, dicek ke DB **sekaligus** (`whereIn`), daftar reserved (`admin`, `root`, `api`, `support`, dll).
   - Frontend: debounce 400 ms + `AbortController` (batalkan request lama).
   - Server-side divalidasi ulang saat submit; race condition ditutup oleh **unique index** DB + tangkap `QueryException` duplicate → kembalikan error "username baru saja dipakai".
   - Catatan: username di Pterodactyl adalah **akun panel**. Jika order oleh user yang sudah login, field username di form order sebenarnya tidak diperlukan — perlu keputusan (bagian J).
5. **Provisioning**: lihat B5. Notifikasi via email (mailer bawaan) + status di `/orders`.
6. **Customer dashboard**: data server dari Client API bawaan (`/api/client`), status running dari websocket/resources yang sudah ada. Tidak ada UI palsu.

---

## F. Analisis Keamanan

| Area | Rencana |
|---|---|
| API key | Provisioning internal tanpa API key. Jika pakai HTTP Application API: key di `.env`, hanya permission minimum (servers RW, users RW, nodes/allocations/nests R) |
| Auth & session | Tetap memakai guard & 2FA bawaan; endpoint publik pakai grup `web` + CSRF |
| RBAC | `root_admin` bawaan untuk admin; customer hanya lewat Client API (sudah memfilter server milik user ✅) |
| Isolasi data | Customer **tidak** bisa mengubah limit (Client API memang tidak punya endpoint build ✅); order hanya menerima `plan_id`, resource diambil dari plan di server |
| Node yang diizinkan | Node dipilih server-side dari kelayakan plan, input node dari klien diabaikan/divalidasi ke whitelist |
| Idempotency | Header `Idempotency-Key` + `platform_orders.idempotency_key` UNIQUE + `servers.external_id` UNIQUE |
| Saldo | Debit dalam DB transaction + `lockForUpdate`, ledger append-only, refund otomatis bila gagal final |
| Rate limit | `/register`, `/username/check`, `/order` |
| Webhook (nanti) | Verifikasi signature per provider, simpan hash payload, idempotent |
| Audit | Event `platform:order.*`, `admin:server.*`, `admin:user.*`, `admin:node.*` ke `activity_logs` |
| Error | Pesan generik ke klien, detail di log |

---

## G. Roadmap per File (milestone)

> "Ubah" = file bawaan Pterodactyl yang disentuh (diusahakan minim). "Baru" = file tambahan.

| # | Milestone | Baru | Ubah | Risiko | Kriteria selesai |
|---|---|---|---|---|---|
| 1 | Foundation & design system | `resources/scripts/platform/theme/*`, `resources/scripts/platform/ui/*` (Button, Card, StatCard, Badge, Table, EmptyState, Skeleton), `public/themes/platform/tokens.css`, `config/platform.php` (brand) | `tailwind.config.js`, `GlobalStylesheet.ts`, `templates/wrapper.blade.php` (title/favicon/font), `package.json` (script `clean` lintas OS) | Rendah | Build sukses, semua halaman lama tetap jalan dengan warna/font baru |
| 2 | Public website | `routes/platform.php`, `app/Platform/Http/Controllers/PublicController.php`, Blade `platform/public.blade.php`, entry React `resources/scripts/platform/public/*`, entry webpack baru | `RouteServiceProvider.php` (daftar route publik), `routes/base.php` (perilaku `/`) , `webpack.config.js` | Sedang (konflik `/`) | Landing bisa dibuka tanpa login; statistik berasal dari DB |
| 3 | Plans & pricing | Migrasi `platform_categories/plans/*`, model, `PlanController` (publik + admin), halaman `/plans` | — | Rendah | Admin CRUD plan, publik melihat plan aktif, tidak ada harga hardcoded |
| 4 | Order configuration | `OrderController`, `OrderRequest`, model `Order`, halaman stepper | — | Sedang | Order tersimpan `draft/validated`, server **belum** dibuat |
| 5 | Username availability | `UsernameController`, `UsernameSuggester`, `ReservedUsernames`, `RegisterController` | `routes/auth.php` (route register) | Rendah | Cek real-time, saran tervalidasi, uji race (2 request bersamaan) |
| 6 | Integrasi Pterodactyl | `Platform/Provisioning/ProvisionerInterface`, `InternalProvisioner` (pakai `ServerCreationService`), `HttpApplicationProvisioner` (opsional) | — | Sedang | Unit test dengan mock Wings |
| 7 | Automatic provisioning | `ProvisionServerJob`, Wallet (migrasi + service), ledger, refund | `.env` (queue redis di production) | **Tinggi** (uang/saldo) | Order idempotent, retry, refund, tidak ada server ganda |
| 8 | Customer dashboard | `platform/dashboard/*`, `/billing`, `/orders` | `components/App.tsx`, `routers/DashboardRouter.tsx`, `routers/routes.ts`, `NavigationBar.tsx` | Sedang | Semua menu server bawaan tetap berfungsi |
| 9 | Admin overview | `Admin/Platform/OverviewController`, `MonitoringService`, `CaptureMetricsCommand` (scheduler), view/React admin overview | `routes/admin.php` (route baru), `Admin/BaseController.php` (atau redirect), `layouts/admin.blade.php` | Sedang | Tidak ada angka palsu; status Unknown bila belum dicek |
| 10 | Node monitoring | `Wings/DaemonNodeServersRepository` (`GET /api/servers`), widget per node | `admin/nodes/index.blade.php`, `admin/nodes/view/index.blade.php` | Sedang | Data per node dari Wings + DB |
| 11 | Restyle admin | `public/themes/platform/admin.css` (override AdminLTE) | `layouts/admin.blade.php` + view admin satu per satu | Sedang (banyak file) | Semua CRUD admin tetap lolos uji manual |
| 12 | Payment-ready | `Platform/Payments/PaymentProviderInterface`, `PaymentManager`, `WebhookController` (nonaktif), migrasi `platform_payments` | — | Rendah | Tidak ada provider aktif, tidak ada simulasi |
| 13 | Security & optimasi | Rate limiter, audit listener admin, policy | `RouteServiceProvider.php` (rate limiter) | Sedang | Checklist bagian F lolos |
| 14 | Testing & deploy | Test feature/unit per modul, `CUSTOMIZATION.md`, panduan deploy | — | — | PHPUnit hijau, build production sukses |

---

## H. Analisis Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Upgrade `upstream` konflik | Tinggi | Kode di namespace `platform`, ubah file inti minimal, catat daftar file inti yang diubah di `CUSTOMIZATION.md` |
| Rewrite admin ke React | Sangat tinggi (40 halaman) | Tahap awal: **restyle CSS AdminLTE** + halaman baru dibuat React; rewrite penuh opsional nanti |
| "VPS KVM" tidak didukung Pterodactyl | Fitur tidak bisa jalan | Tampilkan hanya kategori Container dulu; VPS butuh integrasi terpisah (Proxmox API, dll) |
| Statistik host tidak ada di Wings | Dashboard kosong | Collector terpisah; UI menampilkan "belum terpasang" |
| Polling Wings per server berat | Lambat | 1 call `/api/servers` per node + cache 15–30 dtk + snapshot terjadwal |
| Saldo ganda / server ganda | Kerugian | Transaction + lock + idempotency key + unique `external_id` |
| Migrasi DB baru | Sedang | Hanya tabel baru berprefix `platform_`, **tidak mengubah tabel bawaan** |
| Lokal Windows tanpa Wings | Tidak bisa tes console/provisioning penuh | Siapkan 1 VPS Linux / WSL2 + Docker untuk Wings |
| Dependensi frontend tua | Sulit pakai lib modern | Jangan upgrade React/router di tahap awal; komponen baru kompatibel React 16 |

---

## I. Acceptance Criteria (checklist)

- [ ] Semua fitur bawaan (console, files, databases, schedules, backups, network, startup, settings, users, activity, admin CRUD) lolos uji manual setelah tiap milestone.
- [ ] `yarn build:production` & PHPUnit sukses.
- [ ] `/`, `/plans` bisa dibuka tanpa login; tidak ada harga/statistik hardcoded.
- [ ] Order tidak membuat server sebelum konfirmasi & validasi.
- [ ] Request order ganda dengan idempotency key sama → 1 server, 1 debit.
- [ ] Provisioning gagal → status `failed`, saldo dikembalikan, tidak muncul "berhasil".
- [ ] Cek username: debounce, saran yang tampil semuanya tersedia, validasi ulang di server.
- [ ] Customer tidak bisa melihat server user lain, tidak bisa memilih node di luar whitelist, tidak bisa akses `/admin`.
- [ ] Admin overview tidak menampilkan angka/status yang tidak benar-benar dicek.
- [ ] Tampilan konsisten (satu set token & komponen) di desktop, tablet, mobile.
- [ ] LICENSE & copyright Pterodactyl tetap utuh.

---

## J. Rekomendasi Akhir & Keputusan yang Dibutuhkan

**Urutan paling optimal:** 1 → 3 → 2 → 5 → 4 → 6 → 7 → 8 → 9 → 10 → 11 → 12 → 13 → 14
(design system dulu, lalu data plan supaya landing & order tidak pakai data palsu; provisioning setelah order stabil; admin monitoring setelah fondasi siap).

**Keputusan yang perlu kamu ambil sebelum coding:**

1. **Gambar referensi** (Yupra & dashboard ungu) belum terlampir — kirim ulang supaya token warna/layout bisa difinalkan.
2. **Nama brand, logo, font.**
3. **Admin:** restyle AdminLTE + halaman baru React (disarankan) **atau** rewrite seluruh admin ke React?
4. **URL `/`:** landing untuk semua & dashboard pindah ke `/dashboard` (disarankan) **atau** landing di URL lain?
5. **Provisioning:** service internal (disarankan, tanpa API key) **atau** wajib lewat HTTP Application API?
6. **VPS KVM:** tunda dulu (hanya Container) **atau** siapkan integrasi hypervisor terpisah?
7. **Username di form order:** hanya untuk tamu yang sekaligus mendaftar, atau semua user?
8. **Sistem koin:** saldo diisi manual oleh admin dulu (tanpa payment gateway)?
9. **Monitoring host:** boleh pasang `node_exporter`/agent di tiap node?
10. **Bahasa:** ID/EN sejak awal atau EN dulu?
