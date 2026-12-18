# ARCHITECTURE — GENTA Pangan Banten

**Status**: aktif · 2026-11-23

## Topologi aliran data

```
CCTV dapur (RTSP, port 554, IP publik per dapur)
        │  pull on-demand (sourceOnDemand)
        ▼
MediaMTX di server pusat ──► WHEP (:8889/<stream_key>/whep) dulu, fallback HLS (:8888/<stream_key>/index.m3u8) ──► Browser pengawas/admin (hls-player.js)
        ▲
        └─ Control API (:9997) ◄── Laravel (MediaMtxClient)

CctvReconcile (tiap 2 menit: paths/list `available` + probe HLS + ffprobe fallback + state machine flapping; webhook runOnAvailable/Unavailable = sinyal real-time) ──► status cctvs ──► FCM alert (cooldown per kamera)
Laravel (web + /api/mobile via Sanctum) ──► PostgreSQL (jobs/cache/sessions juga di DB)
```

Tidak ada rekaman; tidak ada broadcasting/WebSocket; tidak ada `routes/api.php` (routes mobile di `web.php`, prefix `/api/mobile`, middleware `auth:sanctum`).

## Lapisan aplikasi

| Lapisan | Lokasi | Catatan |
|---|---|---|
| Routing | `routes/web.php` | Semua route + Sanctum di sini; tidak ada `api.php` |
| Controller | `app/Http/Controllers/*` | AdminController, DashboardController, DapurController, CctvController, InspeksiController, LaporanController, CctvAnomalyReportController, Api\MobileController, Auth\AuthController |
| Model | `app/Models/*` | ULID string PK (`keyType=string`, `incrementing=false`); tabel `jobs`/`failed_jobs` sudah bigint auto-increment |
| Policy | `app/Policies/*` | CctvAnomalyReport, Laporan |
| Service | `app/Services/*` | CsvExport, FcmService, MediaMtxClient, RtspProbe |
| Job | `app/Jobs/*` | CctvHealthCheckJob, CctvAlertJob |
| Command | `app/Console/Commands/*` | CctvHealthCheck (tiap menit) |

## Boundary peran
Middleware `role:<nama>` (`App\Http\Middleware\RoleMiddleware`) dan `restrict.platform` (`App\Http\Middleware\RestrictPlatformAccess`): `pengawas` & `kepala_dapur` hanya lewat aplikasi mobile Capacitor, `admin` & `pimpinan` hanya lewat web/desktop. Dashboard peran:
- `admin` → `admin.dashboard` (penuh)
- `pimpinan` → `pimpinan.dashboard` (read-only, ringkasan seluruh sistem)
- `kepala-dapur` → `kepala-dapur.dashboard` (dapur yang ditugaskan)
- `pengawas` → mobile/web terbatas

## Keputusan arsitektur
Bagian "Keputusan" di `TASKS.md`. Ringkasan keputusan terpenting:
1. Pull (bukan push) RTSP; `sourceOnDemand` agar kamera idle tidak mengonsumsi bandwidth/NVR-CPU.
2. URL player diturunkan dari `stream_key`: WHEP (`CCTV_WEBRTC_BASE`) dipakai lebih dulu, HLS (`CCTV_HLS_BASE`) jadi fallback (tidak disimpan di DB; kolom `hls_url`/`ip_address` dihapus).
3. Queue driver database (tidak perlu Redis); `retry_after` 300 > timeout job 180.
4. Tidak ada microservice; satu Laravel monolith.

## Skala
400 dapur × 5 kamera = 2.000 probe / menit ≈ **33,3 probe/detik**. `Schedule::withoutOverlapping()` mencegah tumpang tindih; butuh banyak worker kalau probe sering kena timeout 8 detik.

---

## TRD — Technical Requirements Document

**Status**: aktif · 2026-11-24

### Runtime
| Komponen | Versi / pilihan | Bukti |
|---|---|---|
| PHP | composer `^8.3`; mesin dev 8.5.12 | `composer.json`, `php -v` |
| Laravel | `^13.17` | `composer.json` |
| Database | PostgreSQL (dev `laravel`) | `.env` |
| Queue / cache / session | driver `database` (tabel `jobs`, `failed_jobs`, `cache`, `sessions`) | `.env`, `config/queue.php` |
| Redis | tidak dipakai | `.env.example` hanya placeholder |
| Web server | nginx + php-fpm (Docker dev, issue #168) → prod menyusul | `docker-compose.dev.yml`, `docker/nginx/nginx.conf` |
| Bundler frontend | Vite (`laravel-vite-plugin`) + Tailwind v4 + daisyUI 5 | `package.json` |
| Mobile | Capacitor (`@capacitor/geolocation`) | `package.json` |

### Paket penting
`laravel/sanctum` (token mobile), `laravel/boost`, `laravel/tinker`, `laravel/pail` (dev), `pestphp/pest` (dev), `laravel/pint` (dev), `barryvdh/laravel-dompdf`, `intervention/image`. **Tidak ada**: `laravel/pulse`, `telescope`, `reverb`, `horizon`, Excel package apa pun (export pakai writer manual di `app/Exports`).

### API & layanan eksternal
- **MediaMTX v1.21+** — Control API `POST /v3/config/paths/replace/{name}`, `DELETE /v3/config/paths/delete/{name}`; HLS dipublikasikan di `http://<host>:8888`, `sourceOnDemand: yes`.
- **ffprobe** — health check RTSP (nyata, bukan TCP-connect; TCP tidak mendeteksi token kedaluwarsa/401).
- **FCM** — notifikasi mobile (lihat `app/Services/FcmService.php`).
- **Geolocation** — perhitungan geofence (Haversine) berjalan di aplikasi mobile, bukan di server; API mobile hanya menerima lat/long hasil trigger geofence.

### Target infrastruktur (produksi)
Satu server pusat: nginx → php 8.3 + Postgres, queue workers (±10), scheduler, MediaMTX. Dapur: CCTV di belakang NAT dengan port-forward 554 → padatan IPs publik; tanpa VPN untuk produksi. HTTPS wajib (lihat `../SECURITY.md`).

### Batas & aturan
- Tidak menyimpan token RTSP asli di doc/repo (`.env` only).
- Health check hanya mengubah status saat transisi `online↔offline`; `maintenance` tidak ditimpa; alert hanya pada transisi.
- `jobs` & `failed_jobs` PK sudah auto-increment.
- Zona waktu: `Asia/Jakarta` (WIB).

---

<!-- Teknologi & struktur direktori (dipindah dari README.md) -->

### Arsitektur

#### Teknologi

| Lapisan | Teknologi |
| --- | --- |
| Backend | Laravel 13, PHP 8.5, Laravel Sanctum |
| Frontend | Blade, Tailwind CSS 4, daisyUI 5, Alpine.js 3, Leaflet, Vite 8 |
| Database | PostgreSQL (driver `pgsql`) |
| Queue / cache / session | driver `database` |
| Streaming CCTV | MediaMTX (HLS) + health check ffprobe |
| Mobile | Capacitor (Android) |
| Notifikasi | Firebase Cloud Messaging |
| Pengujian | Pest 5 — suite harus hijau (angka tes mengikuti keluaran `vendor/bin/pest`) |
| Kualitas Kode | Laravel Pint |
| Container | Docker Compose v2 (dev: app, Postgres, MediaMTX) — `Dockerfile` multi-stage di root; stage prod menyusul |

#### Struktur Direktori

```text
app/
├── Console/                  # Perintah Artisan kustom
├── Exports/                  # Kelas ekspor data
├── Http/
│   ├── Controllers/          # Controller web per modul
│   │   ├── Api/              # MobileController
│   │   └── Auth/             # AuthController
│   ├── Middleware/           # RoleMiddleware, RestrictPlatformAccess
│   └── Requests/             # Validasi form request
├── Jobs/                     # Pekerjaan antrean
├── Models/                   # Model Eloquent
├── Policies/                 # Kebijakan otorisasi
├── Services/                 # CsvExport, FcmService, MediaMtxClient, RtspProbe
└── helpers.php

resources/views/
├── admin/                    # Panel administrator
├── pimpinan/               # Panel pimpinan
├── pengawas/                 # Panel pengawas
├── kepala-dapur/             # Panel kepala dapur
├── auth/                     # Halaman autentikasi
├── components/               # Komponen Blade
└── layouts/                  # Layout utama

routes/web.php                # Rute web dan API mobile
database/migrations/          # Skema database
database/seeders/             # Data demo: user, dapur Banten, CCTV, laporan, settings, anomali
android/                      # Proyek Capacitor (Android)
Dockerfile                    # multi-stage: base (php:8.5-cli) + dev (Composer, Node/Vite)
docker-compose.yml            # base: app + postgres (healthcheck /up, depends_on healthy)
docker-compose.dev.yml        # override dev: target dev, .env.dev, bind-mount, mediamtx
mediamtx.yml                  # konfigurasi MediaMTX (dipakai host maupun container)
.env.dev                      # env khusus Docker dev (jalur lokal tetap pakai .env)
tests/                        # Tes Pest (Feature & Unit)
```
