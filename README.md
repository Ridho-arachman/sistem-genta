<div align="center">

<img src="public/logo.png" alt="GENTA Pangan Banten" width="120">

# GENTA Pangan Banten

**Sistem Pengawasan Dapur MBG (Makan Bergizi Gratis) — Provinsi Banten**

[![CI](https://github.com/Ridho-arachman/sistem-genta/actions/workflows/ci.yml/badge.svg)](https://github.com/Ridho-arachman/sistem-genta/actions/workflows/ci.yml)
[![Security](https://github.com/Ridho-arachman/sistem-genta/actions/workflows/security.yml/badge.svg)](https://github.com/Ridho-arachman/sistem-genta/actions/workflows/security.yml)

[![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-4169E1?logo=postgresql&logoColor=white)](https://www.postgresql.org/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![Pest](https://img.shields.io/badge/Pest-5-8B5CF6?logo=php&logoColor=white)](https://pestphp.com/)
[![Release](https://img.shields.io/github/v/release/Ridho-arachman/sistem-genta?logo=github&label=release)](https://github.com/Ridho-arachman/sistem-genta/releases)
[![License](https://img.shields.io/badge/License-Internal-lightgrey)](#lisensi)

</div>

---

## Daftar Isi

- [About](#about)
- [Ringkasan](#ringkasan)
- [Fitur Utama](#fitur-utama)
- [Peran dan Hak Akses](#peran-dan-hak-akses)
- [Arsitektur](#arsitektur)
- [Mode Pengembangan](#mode-pengembangan)
- [Deployment](#deployment)
- [Konfigurasi](#konfigurasi)
- [Akun Awal](#akun-awal)
- [API Mobile](#api-mobile)
- [Build Aplikasi Mobile](#build-aplikasi-mobile)
- [Pengujian dan Kualitas Kode](#pengujian-dan-kualitas-kode)
- [Keamanan](#keamanan)
- [Release](#release)
- [Dokumentasi](#dokumentasi)
- [Lisensi](#lisensi)

## About

GENTA Pangan Banten adalah sistem pengawasan operasional program Makan Bergizi Gratis (MBG) di Provinsi Banten. Masalah yang dipecahkan: data dapur, kamera CCTV, laporan pengawas, dan anomali CCTV selama ini terpencar dan tidak bisa dipantau dari satu tempat. GENTA menyatukannya dalam satu aplikasi web internal — pendataan dapur dan CCTV, health check kamera otomatis, alur laporan hingga tindak lanjut anomali, serta API untuk aplikasi mobile pengawas.

Sistem dipakai delapan peran: `admin` (kelola seluruh data), `pimpinan` (pemantauan dan ekspor), `pengawas` (laporan lapangan), `kepala_dapur` (status dapur sendiri), `humas` (modul Berita), `sdm` (modul Pegawai), `organisasi` (modul Organisasi), dan `mitra` (modul Dapur terbatas).

Status saat ini: **pengembangan menuju pilot** — belum dipakai penuh di produksi. Urutan rilis dan sisa pekerjaan dilacak di [TASKS.md](TASKS.md) serta [board Kanban](https://github.com/users/Ridho-arachman/projects/17); riwayat perubahan ada di [CHANGELOG.md](CHANGELOG.md).

## Ringkasan

Aplikasi dibangun di atas Laravel 13 dengan empat panel pengguna yang terpisah sesuai peran: administrator, pimpinan, pengawas lapangan, dan kepala dapur.

## Fitur Utama

| Modul | Cakupan |
| --- | --- |
| **Autentikasi** | Login, logout, lupa dan reset password, redirect berbasis peran, rate limiting, onboarding akun divisi (undangan email, wajib ganti password, nonaktifkan akun) |
| **Dashboard** | Ringkasan statistik dan aktivitas sesuai peran pengguna |
| **Dapur** | CRUD data dapur, status operasional, progres, geofence, data wilayah |
| **CCTV** | Registrasi perangkat, health check otomatis (ffprobe), status, live preview HLS, monitoring terpusat |
| **Anomali CCTV** | Pelaporan, penanganan, dan ekspor data anomali |
| **Laporan** | Penyusunan laporan pengawas dan tindak lanjut |
| **Inspeksi** | Pemantauan laporan inspeksi pengawas dan ekspor (index, create, export) |
| **Manajemen Pengguna** | CRUD pengguna, arsip, pemulihan, hapus permanen, jejak audit, serta pengaturan izin modul per user |
| **Pengaturan** | Pengaturan aplikasi dan pengelolaan profil, email, serta password |
| **Notifikasi** | Push notification melalui Firebase Cloud Messaging |
| **API Mobile** | Registrasi token FCM, sinkronisasi lokasi, geofence, auto check-in |
| **Portal Modul (SSO-modul)** | Satu login, satu sesi domain; launcher `/portal` menampilkan hanya kartu modul yang diizinkan; akses per modul (`module.users`, `module.dapur`, `module.cctv`, `module.cctv_anomalies`, `module.reports`, `module.settings`, `module.berita`, `module.pegawai`, `module.organisasi`), tanpa SSO eksternal/OAuth/Keycloak |
| **Berita (divisi Humas)** | CRUD berita draft/published, slug unik, penulis, gambar, status, published_at |
| **Pegawai (divisi SDM)** | CRUD pegawai (NIP, jabatan, divisi, unit organisasi), pivot pegawai-dapur, status |
| **Organisasi (divisi Organisasi)** | CRUD Unit Organisasi (hirarki kode/nama/parent/level) + Program Pembinaan |
| **Dapur Mitra (divisi Mitra)** | CRUD dapur milik mitra sendiri + status verifikasi, scopeForUser fail-closed |

## Peran dan Hak Akses

| Modul | `admin` | `pimpinan` | `pengawas` | `kepala_dapur` | `humas` | `sdm` | `organisasi` | `mitra` |
| --- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| Dashboard | Lihat | Lihat | Lihat | Lihat | Lihat | Lihat | Lihat | Lihat |
| Dapur | Kelola | Lihat | Detail saja | Lihat | — | — | — | Kelola (sendiri) |
| CCTV | Kelola | Lihat | — | Lihat | — | — | — | — |
| Anomali CCTV | Kelola | Lihat + ekspor | — | — | — | — | — | — |
| Inspeksi | Kelola | Lihat + ekspor | Lihat | — | — | — | — | — |
| Laporan | Kelola | — | Buat | — | — | — | — | — |
| Manajemen Pengguna | Kelola | — | — | — | — | — | — | — |
| Pengaturan | Kelola | Lihat | Lihat | Lihat | — | — | — | — |
| Berita | Kelola | — | — | — | Kelola | — | — | — |
| Pegawai | Kelola | — | — | — | — | Kelola | — | — |
| Organisasi | Kelola | — | — | — | — | — | Kelola | — |

Otorisasi diterapkan melalui `RoleMiddleware` + `restrict.platform` (gate platform) pada level rute, dan `Policy`/`$this->authorize()` di level model (`BeritaPolicy`, `CctvAnomalyReportPolicy`, `DapurPolicy`, `LaporanPolicy`, `PegawaiPolicy`, `PegawaiDapurPolicy`, `ProgramPembinaanPolicy`, `UnitOrganisasiPolicy`). Akses ke tiap modul web difiatkan oleh izin `module.*` (Spatie `laravel-permission`) — portal (`/portal`) hanya menampilkan kartu modul yang diizinkan akun; tanpa izin → 403. `users.role` tetap digunakan untuk gate platform dan scope dapur.

> Akses dibatasi per platform lewat `RestrictPlatformAccess` (`restrict.platform`): `pengawas` dan `kepala_dapur` hanya bisa lewat aplikasi mobile Capacitor (`User-Agent` `GentaCapacitor` atau cookie `capacitor_app=1`), sedangkan `admin`, `pimpinan`, `humas`, `sdm`, `organisasi`, `mitra` hanya lewat web/desktop browser. Akses dari platform yang salah akan di-logout dan diarahkan ke login.

## Arsitektur

### Teknologi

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
| Container | Docker Compose (dev: app, queue, scheduler, Vite, Postgres, MediaMTX); prod: image Docker via Dokploy Compose |

### Struktur Direktori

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
docker/                       # Dockerfile dan Docker Compose (dev)
tests/                        # Tes Pest (Feature & Unit)
```

## Mode Pengembangan

Pengembangan memakai Docker Compose — **tidak memakai Kubernetes**. Rincian produksi ada di [Deployment](#deployment).

Semua perintah dijalankan dari **root repo**. Ada **dua mode dev**, masing-masing memakai berkas env sendiri:

| Mode | Berkas env | Catatan |
| --- | --- | --- |
| **Lokal** (tanpa Docker) | `.env` (tidak di-commit) | Belum ada? `cp .env.example .env`, lalu isi `APP_KEY`, `DB_PASSWORD`, dan `FCM_SERVER_KEY`. Untuk PostgreSQL di host set `DB_HOST=127.0.0.1`. `.env` adalah sumber kebenaran nilai aplikasi di mode ini. |
| **Docker dev** (Compose) | `.env.dev` (sudah di-commit, dev-safe) | Stack dev otomatis membaca `.env.dev` lewat `env_file` — **tidak perlu file `.env` sama sekali**, tidak ada flag `--env-file`. |

`.env.dev` sengaja tanpa rahasia asli (`APP_KEY` kosong; smoke dan health check jalan tanpa key). Kalau butuh login/session penuh di dev container: jalankan `php artisan key:generate --show` di host, tempel hasilnya ke baris `APP_KEY` di `.env.dev` lokal — jangan commit perubahan itu. Produksi memakai template `.env.production.example` (nilai diisi di panel Dokploy, tidak di-commit) — lihat [Konfigurasi](#konfigurasi).

**Berlaku untuk kedua mode dev:** pakai IP LAN laptop di berkas env mode Anda — `.env` (mode lokal) atau `.env.dev` (`APP_URL=http://192.168.101.6:8000`; ubah lokal tanpa commit) — dan di `capacitor.config.json` (`"url": "http://192.168.101.6:8000"`). `vite.config.js` membaca host dari `APP_URL`, jadi `public/hot` (`http://<IP>:5173`) ikut berubah otomatis. HP harus satu Wi-Fi dengan PC. Setelah seeding, **simpan ulang tiap kamera** (Edit → Save) supaya `stream_key` terdaftar sebagai path MediaMTX.

> IP Wi-Fi dari DHCP bisa berubah. Setelah ganti IP, perbarui dua file di atas dan jalankan `npx cap copy android` saat membangun ulang APK supaya salinan IP di `android/app/src/main/assets/capacitor.config.json` ikut ter-refresh. Halaman "Alamat server" (`public/index.html`) juga bisa menerima IP baru lewat formnya tanpa install ulang APK.

### Dev lokal (tanpa Docker)

Prasyarat: PHP 8.5 beserta ekstensi Laravel, Composer 2, Node.js 20+, PostgreSQL, dan MediaMTX. Belum ada `.env`? `cp .env.example .env` lalu isi `APP_KEY` (`php artisan key:generate`) — untuk PostgreSQL di host set `DB_HOST=127.0.0.1`. Nilai `.env` mode ini: `DB_CONNECTION=pgsql`, `CCTV_HLS_BASE=http://127.0.0.1:8888`, `CCTV_MEDIAMTX_API=http://127.0.0.1:9997`.

Pakai **empat terminal terpisah**:

```bash
php artisan serve          # web server
php artisan queue:work     # antrean (health check, notifikasi, ekspor)
php artisan schedule:work  # scheduler — health check tiap menit
.\mediamtx.exe .\docker\mediamtx.yml   # media server (sesuaikan path binary)
```

Siapkan database dengan `php artisan migrate --force` lalu `php artisan db:seed`. Cek MediaMTX dengan `curl -s http://127.0.0.1:9997/v3/paths/list` dan `curl -s -I http://127.0.0.1:8888/`. Aset produksi sudah ada di `public/build`, jadi `npm run dev` hanya perlu dijalankan bila aset belum ter-build.

Streaming tidak memutar `rtsp_url` langsung di browser: Laravel mendaftarkan `stream_key` ke MediaMTX lewat Control API, lalu browser memutar **WebRTC/WHEP dulu** (`CCTV_WEBRTC_BASE/{stream_key}/whep`) dan jatuh ke **HLS** (`CCTV_HLS_BASE/{stream_key}/index.m3u8`) bila WHEP tidak tersedia. Preview ada di halaman **detail CCTV** maupun kartu Monitoring CCTV, dan kartu tetap memutar selama `stream_key` terdaftar walau badge status masih `offline` (status diperbarui tiap menit oleh health check).

> `CCTV_HLS_BASE` wajib `http://127.0.0.1:8888` saat preview dibuka dari browser pada PC yang menjalankan MediaMTX: MediaMTX memasang cookie `Secure` untuk HLS, dan browser hanya menerimanya pada origin yang trusted — `http://127.0.0.1` dan `http://localhost` ya, `http://192.168.x.x` tidak. Kalau preview dibuka dari Android/WebView di Wi-Fi (bukan dari PC MediaMTX), letakkan MediaMTX di belakang HTTPS atau pakai WebRTC (`:8889`) sebagai pengganti HLS; mengganti `CCTV_HLS_BASE` ke IP LAN saja **tidak** cukup.

> Status kamera memakai `CCTV_HLS_BASE` juga: health check meminta `index.m3u8?cookieCheck=1` untuk memastikan stream benar-benar bisa diputar (bukan sekadar path terdaftar di MediaMTX). Karena itu preview yang jalan di browser **pasti** berarti status `online`, dan RTSP yang mati/kedaluwarsa akan turun jadi `offline`. Satu kamera mati butuh waktu tunggu sumber sampai `sourceOnDemandStartTimeout` (default 10 detik) sebelum status berubah.

### Dev Docker (Docker Compose)

Prasyarat: Docker Engine native (WSL 2) + Compose plugin (Docker Desktop tidak perlu). PHP, Composer, Node.js, dan PostgreSQL sudah ada di container — tidak perlu dipasang di host. Docker Compose memakai `docker-compose.yml` (fondasi) + `docker-compose.override.yml` (dev, otomatis); berkas env `.env.dev` (sudah di-commit) dibaca langsung oleh override lewat `env_file` — mode ini **tidak perlu file `.env`**. Compose menimpa `DB_CONNECTION=pgsql` dan `DB_HOST=postgres` di dalam container.

```bash
docker compose up -d --build
docker compose exec app sh
```

Perintah kedua membuka shell di container `app`. Dari situ jalankan perintah apa pun langsung di lingkungan aplikasi, misalnya:

```bash
php artisan migrate --force
php artisan db:seed
php artisan tinker
php artisan test --compact
```

Ketik `exit` untuk keluar. `db:seed` mengisi data demo dan aman diulang.

Service yang ikut jalan: `app` (`:8000`), `queue`, `scheduler`, `vite` (`:5173`), dan `postgres`. MediaMTX/CCTV belum masuk stack compose ini — menyusul di issue terpisah; konfigurasinya (`docker/mediamtx.yml`) tetap ada. `vendor/` dan `node_modules/` ada di named volume, jadi saat pertama jalan container menjalankan `composer install`/`npm ci` sendiri (butuh internet).

Hot reload: source di-bind-mount ke `/app` dan Vite jalan sebagai service, jadi **tidak perlu `npm run dev` maupun `npm run build` di host** saat CSS, Blade, atau JS berubah. Kalau CSS/JS gagal dimuat (`net::ERR_FAILED`) setelah ganti IP, hapus `public/hot` dan `public/fonts-manifest.dev.json`, lalu:

```bash
docker compose up -d --force-recreate vite
```

Buka `http://192.168.101.6:8000`. Detail teknis: [docker/README.md](docker/README.md).

## Deployment

Produksi memakai image Docker `genta-app:prod` sebagai **Dokploy Compose Application** (`docker-compose.yml` + `docker-compose.prod.yml`, port 8080) — Vite dev server tidak dipakai. Langkah lengkap (ENV, Traefik domain + TLS, Postgres Dokploy, checkpoint jaringan, backup pg_dump, monitoring Uptime Kuma): [DEPLOYMENT.md](DEPLOYMENT.md).

## Konfigurasi

Konfigurasi utama berada di berkas env mode Anda — `.env` (lokal) atau `.env.dev` (dev Docker); produksi memakai template `.env.production.example` (nilai asli diisi di panel Dokploy, tidak di-commit). Variabel yang perlu diperhatikan:

| Variabel | Keterangan |
| --- | --- |
| `APP_URL` | URL dasar aplikasi — pakai IP LAN (mis. `http://192.168.101.6:8000`) supaya HP bisa mengakses; dibaca juga oleh `vite.config.js` |
| `DB_CONNECTION`, `DB_HOST` | Compose dev memaksa `pgsql` dan host `postgres` di dalam container (`.env.dev` sudah berisi nilai itu); `.env.example` tetap `sqlite` untuk jalur lokal tanpa Docker — set `DB_HOST=127.0.0.1` bila PostgreSQL di host |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Driver session, cache, dan antrean (`database`) |
| `FCM_SERVER_KEY` | Server key Firebase Cloud Messaging untuk push notification (wakili variabel yang dibaca `FcmService`) |
| `CCTV_HLS_BASE` | Base URL HLS media server (kosong = preview kamera tidak tampil) |
| `CCTV_MEDIAMTX_API`, `CCTV_MEDIAMTX_USER`, `CCTV_MEDIAMTX_PASS` | Control API MediaMTX dan kredensialnya (kosong = sinkronisasi path nonaktif); Compose memaksa `http://mediamtx:9997`, jalur tanpa Docker pakai `http://127.0.0.1:9997` |
| `CCTV_MEDIAMTX_RTSP` | Alamat RTSP MediaMTX untuk path turunan (kamera dengan RTSP URL sama) |
| `CCTV_WEBRTC_BASE` | Base URL WebRTC/WHEP media server (kosong = pemutar hanya HLS) |
| `CCTV_PROBE_TIMEOUT` | Batas waktu probe ffprobe per kamera (detik) |
| `CCTV_FFPROBE` | Nama/path binary ffprobe (kosongkan saja bila `ffprobe` sudah ada di PATH) |

Nilai sensitif seperti `.env`, keystore, dan cookie lokal tidak disertakan dalam repositori.

## Akun Awal

Setelah menjalankan `php artisan db:seed` lewat shell container `app` (atau `php artisan migrate --seed` di host), tersedia akun berikut:

| Email | Password | Peran |
| --- | --- | --- |
| `admin@test.com` | `password` | Administrator |
| `pimpinan@test.com` | `password` | Pimpinan |
| `pengawas@test.com` | `password` | Pengawas |
| `pengawas2@test.com` | `password` | Pengawas |
| `pengawas3@test.com` | `password` | Pengawas |
| `kepaladapur@test.com` | `password` | Kepala Dapur |

> Akun di atas hanya untuk pengembangan. Seluruh kredensial wajib diganti sebelum digunakan di lingkungan produksi.

## API Mobile

Endpoint mobile tersedia pada prefix `api/mobile` dan menggunakan autentikasi token Sanctum.

```http
Authorization: Bearer <token>
```

| Method | Endpoint | Deskripsi |
| --- | --- | --- |
| `POST` | `/api/mobile/fcm-token` | Menyimpan token FCM perangkat |
| `POST` | `/api/mobile/absensi/auto-checkin` | Check-in otomatis berdasarkan lokasi |

## Build Aplikasi Mobile

```bash
npm run build
npx cap sync android
```

Setelah itu bangun APK lewat Android Studio (`Build > Generate Signed App Bundle / APK`) atau `./gradlew assembleRelease` dari direktori `android/`. Skrip build batch/PowerShell yang dulu ada sudah dihapus dari repositori.

APK release ditandatangani menggunakan `gentapangan.keystore` — sesuai `storeFile` di `android/app/build.gradle`, file ini tidak disimpan di repositori (`.gitignore` mem-ignore `*.keystore`), jadi tiap pembuat APK menyediakan sendiri.

## Pengujian dan Kualitas Kode

```bash
php artisan test --compact
```

Cakupan pengujian mencakup autentikasi dan rate limit login, CCTV (health check, sinkronisasi MediaMTX, anomali), dapur, laporan, dan API mobile. Backend memakai SQLite in-memory dan server MediaMTX dipaksa nonaktif agar tes tetap terisolasi dari jaringan nyata.

Menjalankan formatter:

```bash
vendor/bin/pint --dirty
```

CI (GitHub Actions) menjalankan `composer validate`, Pint, Pest, dan build aset (`npm run build`) pada setiap push dan pull request — lihat [`.github/workflows/ci.yml`](.github/workflows/ci.yml).

## Keamanan

- Otorisasi berbasis peran pada rute dan kebijakan pada level model
- Proteksi CSRF, escaping output Blade, dan pencegahan SQL injection melalui Eloquent
- Rate limiting pada rute autentikasi (limiter `auth`: 5/menit IP + 30/menit email), API mobile (limiter `mobile`: 30/menit per user), dan semua rute web terproteksi (limiter `web`: 60/menit per user per rute)
- Hashing password dengan bcrypt
- Token API Sanctum (`expiration` masih `null` di `config/sanctum.php`, atur bila ingin token kedaluwarsa)
- Kolom audit dan soft delete untuk manajemen pengguna

Laporkan potensi kerentanan secara internal kepada tim pengelola sistem, bukan melalui issue publik.

## Release

Versi mengikuti [Semantic Versioning](https://semver.org/) `vMAJOR.MINOR.PATCH`. Riwayat rilis tercatat di [halaman Releases](https://github.com/Ridho-arachman/sistem-genta/releases) dan di [CHANGELOG.md](CHANGELOG.md).

Alur rilis:

1. Perbarui [CHANGELOG.md](CHANGELOG.md) — pindahkan isi `Unreleased` ke versi baru (format [Keep a Changelog](https://keepachangelog.com/en/1.0.0/)).
2. Gunakan [Conventional Commits](https://www.conventionalcommits.org/) pada setiap commit: `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`.
3. Buat tag lalu push (branch ikut terkirim agar commit rilis ada di remote):
   ```bash
   git tag v2.1.0
   git push origin master --follow-tags
   ```
4. Workflow [`.github/workflows/release.yml`](.github/workflows/release.yml) berjalan otomatis: Pint, Pest, dan build aset dijalankan ulang, lalu GitHub Release diterbitkan dengan catatan yang di-generate dari commit dan label pull request (kategori diatur di [`.github/release.yml`](.github/release.yml)).

Catatan: paket APK release belum dibuat otomatis oleh CI — build dan penandatanganan masih manual karena keystore (`gentapangan.keystore`) tidak disimpan di repositori.

## Dokumentasi
Penamaan docs utama di root repo: [PRD](PRD.md), [ARCHITECTURE](ARCHITECTURE.md), [DATABASE](DATABASE.md), [API](API.md), [TESTING](TESTING.md), [CHANGELOG](CHANGELOG.md), [TASKS](TASKS.md).

## Lisensi

Aplikasi internal GENTA Pangan Banten. Seluruh hak penggunaan diatur oleh organisasi pengelola.
