# DEVELOPMENT — Menjalankan, build mobile, dan rilis

**Status**: aktif · dipindah dari `README.md` saat perampingan dokumen root (2026-12-14, issue #125).

Ringkasan singkat ada di [README](../README.md); konfigurasi env di [ENV.md](ENV.md), endpoint di [API.md](API.md), pengujian di [TESTING.md](TESTING.md), keamanan di [../SECURITY.md](../SECURITY.md).

---

## Mode Pengembangan

Pengembangan memakai Docker Compose v2 dari **root repo** (`docker-compose.yml` + override `docker-compose.dev.yml`, image dari `Dockerfile` multi-stage). Deployment produksi menyusul — lihat [Deployment](#deployment).

Aturan env terpisah: jalur **lokal tanpa Docker** memakai `.env` (kalau belum ada, salin dari `.env.example` lalu isi `APP_KEY`, `DB_PASSWORD`, dan `FCM_SERVER_KEY`); jalur **Docker** memakai `.env.dev` lokal (salin dari `.env.dev.example` lalu isi `APP_KEY`; tidak di-commit karena bisa berisi kredensial), dan semua perintah `docker compose` wajib memakai `--env-file .env.dev`.

**Berlaku untuk kedua mode dev:** pakai IP LAN laptop di file env yang aktif — `.env` untuk lokal, `.env.dev` untuk Docker (`APP_URL=http://192.168.101.6:8000`) — dan di `capacitor.config.json` (`"url": "http://192.168.101.6:8000"`). `vite.config.js` membaca host dari `APP_URL`, jadi `public/hot` (`http://<IP>:5173`) ikut berubah otomatis. HP harus satu Wi-Fi dengan PC. Setelah seeding, **simpan ulang tiap kamera** (Edit → Save) supaya `stream_key` terdaftar sebagai path MediaMTX.

> IP Wi-Fi dari DHCP bisa berubah. Setelah ganti IP, perbarui dua file di atas dan jalankan `npx cap copy android` saat membangun ulang APK supaya salinan IP di `android/app/src/main/assets/capacitor.config.json` ikut ter-refresh. Halaman "Alamat server" (`public/index.html`) juga bisa menerima IP baru lewat formnya tanpa install ulang APK.

### Dev lokal (tanpa Docker)

Prasyarat: PHP 8.5 beserta ekstensi Laravel, Composer 2, Node.js 20+, PostgreSQL, dan MediaMTX. Nilai `.env`: `DB_CONNECTION=pgsql`, `CCTV_HLS_BASE=http://127.0.0.1:8888`, `CCTV_MEDIAMTX_API=http://127.0.0.1:9997`. Control API dari `127.0.0.1` jalan tanpa kredensial (entri default loopback MediaMTX); webhook hook `runOnAvailable`/`runOnUnavailable` tidak terkirim di mode ini (hostname `app` hanya resolvable di jaringan Docker) — hanya log noise, fitur webhook ranah Docker dev (issue #151).

Pakai **empat terminal terpisah**:

```bash
php artisan serve          # web server
php artisan queue:work     # antrean (health check, notifikasi, ekspor)
php artisan schedule:work  # scheduler — health check tiap menit
.\mediamtx.exe .\mediamtx.yml   # media server (sesuaikan path binary)
```

Siapkan database dengan `php artisan migrate --force` lalu `php artisan db:seed`. Cek MediaMTX dengan `curl -s http://127.0.0.1:9997/v3/paths/list` dan `curl -s -I http://127.0.0.1:8888/`. Aset produksi sudah ada di `public/build`, jadi `npm run dev` hanya perlu dijalankan bila aset belum ter-build.

Streaming tidak memutar `rtsp_url` langsung di browser: Laravel mendaftarkan `stream_key` ke MediaMTX lewat Control API, lalu browser memutar **WebRTC/WHEP dulu** (`CCTV_WEBRTC_BASE/{stream_key}/whep`) dan jatuh ke **HLS** (`CCTV_HLS_BASE/{stream_key}/index.m3u8`) bila WHEP tidak tersedia. Preview ada di halaman **detail CCTV** maupun kartu Monitoring CCTV, dan kartu tetap memutar selama `stream_key` terdaftar walau badge status masih `offline` (status diperbarui tiap menit oleh health check).

> `CCTV_HLS_BASE` wajib `http://127.0.0.1:8888` saat preview dibuka dari browser pada PC yang menjalankan MediaMTX: MediaMTX memasang cookie `Secure` untuk HLS, dan browser hanya menerimanya pada origin yang trusted — `http://127.0.0.1` dan `http://localhost` ya, `http://192.168.x.x` tidak. Kalau preview dibuka dari Android/WebView di Wi-Fi (bukan dari PC MediaMTX), letakkan MediaMTX di belakang HTTPS atau pakai WebRTC (`:8889`) sebagai pengganti HLS; mengganti `CCTV_HLS_BASE` ke IP LAN saja **tidak** cukup.

> Status kamera memakai `CCTV_HLS_BASE` juga: health check meminta `index.m3u8?cookieCheck=1` untuk memastikan stream benar-benar bisa diputar (bukan sekadar path terdaftar di MediaMTX). Karena itu preview yang jalan di browser **pasti** berarti status `online`, dan RTSP yang mati/kedaluwarsa akan turun jadi `offline`. Satu kamera mati butuh waktu tunggu sumber sampai `sourceOnDemandStartTimeout` (default 10 detik) sebelum status berubah.

### Dev Docker (Docker Compose)

Prasyarat: Docker Desktop (atau Docker Engine + Compose plugin). PHP, Composer, Node.js, PostgreSQL, dan MediaMTX sudah ada di dalam image/container — tidak perlu dipasang di host. Env aplikasi dibaca dari `.env.dev` (bukan `.env` lokal; `CCTV_MEDIAMTX_API=http://mediamtx:9997` sudah terisi di sana), dan compose menimpa `DB_CONNECTION=pgsql`, `DB_HOST=postgres`, `DB_PORT=5432` di dalam container.

```bash
composer docker   # pintasan; identik dengan perintah panjang di bawah
docker compose --env-file .env.dev -f docker-compose.yml -f docker-compose.dev.yml up -d --build
composer docker-shell   # buka jendela terminal baru yang masuk ke container app
```

Matikan semuanya dengan `composer docker-down` (identik dengan `... down`). Pantau log gabungan real-time (app + postgres + mediamtx) dengan `composer docker-logs` — tekan `Ctrl+C` untuk berhenti mengikuti, container tetap jalan.

**pgAdmin (hanya dev)** menyala bareng `composer docker` di [http://pgadmin.localhost:8000](http://pgadmin.localhost:8000) (vhost nginx; perlu entry hosts `127.0.0.1 pgadmin.localhost`) — login pakai `PGADMIN_DEFAULT_EMAIL`/`PGADMIN_DEFAULT_PASSWORD` dari `.env.dev`. Pertama kali masuk, daftarkan server: host `postgres`, port `5432`, dan user/password/nama database dari `DB_*` di `.env.dev` (sekali saja; tersimpan di volume). Start pertama bisa agak lama (±1 menit).

**Worker queue** juga ikut menyala (service `queue`, `php artisan queue:listen`) untuk memproses job tersimpan seperti alert CCTV. Sejak issue #152 (tahap 3) queue memakai **Redis** (service `redis` di compose; `QUEUE_CONNECTION=redis` di `.env.dev`) supaya event webhook + deteksi menahan burst banyak kamera mati bersamaan — alert offline teragregat per dapur + entri kerusakan otomatis. Pakai `queue:listen` di dev (perubahan kode langsung terbaca tanpa restart); **produksi** pakai daemon `queue:work --scale` (lihat `docs/ENV.md`). Log-nya ikut di `composer docker-logs` (filter dengan `docker compose ... logs queue`).

**Scheduler** (service `scheduler`, `php artisan schedule:work`) menjalankan tugas terjadwal — rekonsiliasi CCTV tiap 2 menit (`cctv:reconcile`, cadence konfigurabel via `CCTV_RECONCILE_EVERY_MINUTES`; `routes/console.php`) — sehingga paritas dengan jalur lokal `php artisan schedule:work` terjaga.

Perintah kedua membuka shell di container `app` (di jendela terminal terpisah — terminal interaktif tidak bisa dibawa lewat Composer, jadi jendela baru dibuka otomatis). Dari situ jalankan perintah apa pun langsung di lingkungan aplikasi, misalnya:

```bash
php artisan migrate --force
php artisan db:seed
php artisan tinker
php artisan test --compact
```

Ketik `exit` untuk keluar. `db:seed` mengisi data demo dan aman diulang. Health check `app` otomatis memukul `/up` dan `depends_on` menunggu `postgres` `service_healthy`.

Service yang ikut jalan: `nginx` (satu-satunya port host: `127.0.0.1:8000`), `app` (php-fpm `:9000`, internal), `postgres`, `redis`, `vite` (`:5173`, internal — di-proxy nginx), `queue`, `scheduler`, `mediamtx` (HLS `:8888` via nginx `/hls/`), dan `pgadmin` (vhost `pgadmin.localhost`). Port Control API (9997) **tidak** dipublikasikan ke host (issue #151 — akses dibatasi ke jaringan container); cek API dari dalam container app:

```bash
docker compose exec app curl -s -u "$CCTV_MEDIAMTX_USER:$CCTV_MEDIAMTX_PASS" http://mediamtx:9997/v3/paths/list
```

Service `mediamtx` memakai **image custom** (`docker/mediamtx/Dockerfile`): alpine + curl agar hook `runOnAvailable`/`runOnUnavailable` bisa mengirim webhook ke endpoint internal app (image resmi MediaMTX tidak punya shell/curl). Entrypoint-nya merender `mediamtx.yml` (template) dengan kredensial dari env — isi `CCTV_MEDIAMTX_USER`, `CCTV_MEDIAMTX_PASS`, dan `CCTV_WEBHOOK_TOKEN` di `.env.dev` (contoh di `.env.dev.example`; token acak: `openssl rand -hex 32`). Event webhook tercatat di log app (`docker compose logs app | grep -i webhook`).

Hot reload: source repo di-bind-mount ke `/app` (dengan volume anonim untuk `/app/vendor`, `/app/node_modules`, `/app/public/build` supaya dependency hasil build image tidak tertimpa folder host), jadi ubah PHP/Blade langsung termuat. CSS/JS memakai **Vite dev server** yang sudah jalan otomatis sebagai service `vite` (hot reload aktif terus selama sesi dev); distop-nya dengan `docker compose stop vite`, dan aplikasi otomatis kembali memakai aset build statis di `public/build`.

Buka `http://localhost:8000` (atau IP LAN sesuai `APP_URL` di `.env.dev`).

### Performa dev di Docker (Windows)

Source di-bind-mount dari drive Windows, dan setiap request membaca banyak file (`.env`, config, view) melewati batas host→WSL2 — inilah penyebab utama load halaman dev terasa lambat, bukan kode aplikasi. Angka ukur (404/login, dalam container, issue #143):

| Kondisi | 404 | login |
| --- | --- | --- |
| Bind-mount `D:\` (sebelum) | 0,25–1,15 dtk | 0,37–0,67 dtk |
| Bind-mount + opcache diperbesar + config cache (sekarang) | 0,10–0,17 dtk | 0,29–0,54 dtk |
| Source di filesystem WSL2/container (tanpa tuning apa pun) | 0,02–0,06 dtk | 0,11–0,27 dtk |

Yang sudah dilakukan stack:

- **Opcache dev diperbesar** (20.000 file / 192M, di Dockerfile stage dev) — kapasitas default 10.000 kurang untuk vendor Laravel (>10.000 file PHP), cache penuh bikin PHP meng-compile ulang lewat bind-mount.
- **Config cache saat container start** (service `app`) — menggantikan pembacaan `.env` + 14 file config per request.
- **Batas memori dev dinaikkan** — `app` 384M, `vite` 512M (sebelumnya 256M; vite sempat crash karena habis memori).

Konsekuensi config cache: setelah mengedit `.env.dev` atau file di `config/`, restart ulang service PHP agar cache di-generate ulang — `docker compose --env-file .env.dev -f docker-compose.yml -f docker-compose.dev.yml restart app queue scheduler`. Edit kode PHP/Blade/CSS/JS tetap panas tanpa restart.

Ingin hasil tercepat (tabel baris ketiga, 4–10x): letakkan checkout repo di filesystem WSL2 (mis. clone ke `~/sistem-genta` di dalam distro, lalu jalankan `composer docker` dari sana). Bind-mount antar-direktori WSL2 itu native ext4; bind-mount dari `D:\` melintasi batas VM. Ini pilihan workflow (IDE Windows bisa tetap mengakses lewat `\\wsl$\...`), bukan keharusan.

Health check CCTV dari dalam container kini memakai `CCTV_HLS_BASE_INTERNAL` (`http://mediamtx:8888`) — sebelumnya probe memakai `CCTV_HLS_BASE` (`127.0.0.1:8888`) yang dari dalam container selalu gagal (connection refused) dan membuat log ramai + queue sibuk sia-sia tiap menit.

## Deployment

Produksi **belum di-setup ulang**: folder `k8s/` lama sudah dihapus (issue #123). Stage `builder`/`prod` di `Dockerfile` root, `docker-compose.prod.yml`, dan `.env.prod` menyusul — sampai stage prod ada, jalankan hanya mode dev Compose di atas.

---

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

---

## Build Aplikasi Mobile

```bash
npm run build
npx cap sync android
```

Setelah itu bangun APK lewat Android Studio (`Build > Generate Signed App Bundle / APK`) atau `./gradlew assembleRelease` dari direktori `android/`. Skrip build batch/PowerShell yang dulu ada sudah dihapus dari repositori.

APK release ditandatangani menggunakan `gentapangan.keystore` — sesuai `storeFile` di `android/app/build.gradle`, file ini tidak disimpan di repositori (`.gitignore` mem-ignore `*.keystore`), jadi tiap pembuat APK menyediakan sendiri.

---

## Release

Versi mengikuti [Semantic Versioning](https://semver.org/) `vMAJOR.MINOR.PATCH`. Riwayat rilis tercatat di [halaman Releases](https://github.com/Ridho-arachman/sistem-genta/releases) dan di [CHANGELOG.md](../CHANGELOG.md).

Alur rilis:

1. Perbarui [CHANGELOG.md](../CHANGELOG.md) — pindahkan isi `Unreleased` ke versi baru (format [Keep a Changelog](https://keepachangelog.com/en/1.0.0/)).
2. Gunakan [Conventional Commits](https://www.conventionalcommits.org/) pada setiap commit: `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`.
3. Buat tag lalu push (branch ikut terkirim agar commit rilis ada di remote):
   ```bash
   git tag v2.1.0
   git push origin master --follow-tags
   ```
4. Workflow [`.github/workflows/release.yml`](../.github/workflows/release.yml) berjalan otomatis: Pint, Pest, dan build aset dijalankan ulang, lalu GitHub Release diterbitkan dengan catatan yang di-generate dari commit dan label pull request (kategori diatur di [`.github/release.yml`](../.github/release.yml)).

Catatan: paket APK release belum dibuat otomatis oleh CI — build dan penandatanganan masih manual karena keystore (`gentapangan.keystore`) tidak disimpan di repositori.
