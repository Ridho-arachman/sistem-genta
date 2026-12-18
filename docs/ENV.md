# ENV — Konfigurasi lingkungan

**Status**: aktif · 2026-11-23 · sumber: `.env.example`, `config/*.php`

## Wajib di-set produksi (jangan isi di sini)
`APP_KEY`, `DB_PASSWORD`, `CCTV_FFPROBE` (kalau bukan `ffprobe` di PATH), `CCTV_MEDIAMTX_USER`/`CCTV_MEDIAMTX_PASS` (auth Control API dari container), `CCTV_WEBHOOK_TOKEN` (webhook MediaMTX).

## Aplikasi
| Key | Contoh/default | Fungsi |
|---|---|---|
| `APP_NAME` | `Laravel` (ubah jadi `GENTA Pangan Banten`) | nama aplikasi |
| `APP_ENV` / `APP_DEBUG` | `local` / `true` (dev) | **harus `production` / `false` di server** |
| `APP_URL` | `http://localhost:8000` | base URL (harus `https://...` di produksi) |
| `APP_LOCALE` | `en` (pertimbangkan `id`) | bahasa |
| `BCRYPT_ROUNDS` | `12` | cost bcrypt |
| `LOG_CHANNEL` / `LOG_LEVEL` | `stack` / `debug` | logging |

## Database & driver
`DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE=laravel`, `DB_USERNAME=postgres` (dev). `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database` (semuanya database driver; tidak perlu Redis). `FILESYSTEM_DISK=local`.

## CCTV / MediaMTX
| Key | Default | Fungsi |
|---|---|---|
| `CCTV_HLS_BASE` | `http://localhost:8000/hls` (Docker dev) | Base URL HLS untuk browser, via nginx `/hls/` proxy ke mediamtx:8888 (issue #168). Kosong = preview kamera tidak tampil (`stream_url` = null) |
| `CCTV_MEDIAMTX_API` | (kosong) | Control API MediaMTX, mis. `http://10.x.x.x:9997`. Kosong = sinkronisasi path dinonaktifkan |
| `CCTV_MEDIAMTX_USER` / `_PASS` | (kosong) | Basic auth API + kredensial `authInternalUsers` MediaMTX. Di Docker dev WAJIB diisi (dirender entrypoint image `mediamtx`; default MediaMTX 1.21.x loopback-only = 401 dari container app). Kosong = API fail-closed |
| `CCTV_WEBHOOK_TOKEN` | (kosong) | Token shared webhook MediaMTX (hook `runOnAvailable`/`runOnUnavailable` → endpoint internal `/internal/cctv/mediamtx-events`). Nilai acak, mis. `openssl rand -hex 32`. Kosong = endpoint menolak semua event |
| `CCTV_MEDIAMTX_RTSP` | `rtsp://127.0.0.1:8554` | alamat RTSP MediaMTX untuk path turunan (kamera dengan RTSP URL sama) |
| `CCTV_WEBRTC_BASE` | (kosong di Docker dev) | Base URL WebRTC/WHEP media server. Kosong = pemutar hanya HLS. WHEP off di dev (issue #168): media UDP tidak bisa diproksikan nginx; ditunda ke pembahasan prod |
| `CCTV_PROBE_TIMEOUT` | `8` | timeout ffprobe (detik) per kamera |
| `CCTV_FFPROBE` | `ffprobe` | path/nama binary ffprobe |
| `CCTV_RECONCILE_EVERY_MINUTES` | `2` | cadence `cctv:reconcile` (menit; SLA deteksi 2-5, issue #153) |
| `CCTV_REREGISTER_CHUNK` | `200` | batas re-register path hilang per siklus (~22 ms/path) |
| `CCTV_PROBE_CHUNK` | `50` | ukuran chunk job probe (probe paralel via Http::pool di dalam job) |
| `CCTV_FAILURE_THRESHOLD` | `3` | strike kegagalan berurutan sebelum status `offline` |
| `CCTV_RECOVERY_THRESHOLD` | `1` | strike kesuksesan berurutan sebelum pulih ke `online` |
| `CCTV_ALERT_COOLDOWN_MINUTES` | `5` | cooldown alert per kamera/dapur (jendela unique `CctvAlertJob` / `CctvDapurAlertJob`) |
| `CCTV_ALERT_AGGREGATE_SECONDS` | `60` | jendela agregasi alert offline per dapur (issue #152): kamera mati bersamaan (burst) terhitung dalam SATU notifikasi "Dapur X: N kamera offline" |

## Queue / Redis (issue #152 tahap 3)
| Key | Default | Fungsi |
|---|---|---|
| `QUEUE_CONNECTION` | `database` (lokal) / `redis` (Docker dev) | driver queue. Docker dev memakai `redis` (service `redis` di compose) agar event webhook + deteksi menahan burst banyak kamera mati bersamaan. Mode lokal non-Docker tetap `database` (tanpa Redis di host) |
| `REDIS_CLIENT` | `phpredis` | klien Redis (ekstensi PHP `redis`; butuh image app berisi ekstensi tsb) |
| `REDIS_HOST` / `REDIS_PORT` | `redis` / `6379` | host Redis (Docker: nama service `redis`) |
| Worker produksi | — | daemon `php artisan queue:work` (`--scale` sesuai kebutuhan), bukan `queue:listen` (khas dev). Stack prod menyusul; pola sama dengan dev hanya command worker-nya |

Redis dev: maxmemory 128mb + `noeviction` (job queue tidak di-evict; penuh = write gagal terpantau, bukan loss senyap), tanpa persistensi (queue sementara; entri kerusakan di DB = sumber kebenaran checklist).

## Mail / integrasi
`MAIL_MAILER=log` (dev), `MAIL_*`, `AWS_*` (tidak dipakai saat ini), `VITE_APP_NAME`.

## Aturan
- `.env` tidak pernah di-commit (sudah `.gitignore`).
- Env terpisah per mode: lokal = `.env` (dari `.env.example`), Docker dev = `.env.dev` (dari `.env.dev.example`, tidak di-commit), produksi = `.env.prod` (menyusul, juga tidak di-commit).
- Aturan env terpisah: jalur lokal memakai `.env`; Docker dev memakai `.env.dev` (lokal, tidak di-commit — salin dari `.env.dev.example` lalu isi `APP_KEY`), produksi menyusul memakai `.env.prod`. Semua perintah `docker compose` wajib memakai `--env-file .env.dev`.
- `.env.example` tidak boleh berisi nilai rahasia.
- Perubahan key produksi lewat environment manager / CI secrets, bukan edit manual di server produksi (kecuali darurat).
- `phpunit.xml` memaksa `CCTV_HLS_BASE=""`, `CCTV_MEDIAMTX_API=""`, dan `CCTV_WEBHOOK_TOKEN=""` (test hermetic).
- Device API mobile menggunakan `APP_URL` sebagai base; tidak ada variabel `API_BASE_URL` terpisah.

---

<!-- Ringkasan konfigurasi (dipindah dari README.md) -->

## Konfigurasi

Konfigurasi utama berada di `.env`. Variabel yang perlu diperhatikan:

| Variabel | Keterangan |
| --- | --- |
| `APP_URL` | URL dasar aplikasi — pakai IP LAN (mis. `http://192.168.101.6:8000`) supaya HP bisa mengakses; dibaca juga oleh `vite.config.js` |
| `DB_CONNECTION`, `DB_HOST` | Compose menimpa `pgsql` + host `postgres` di dalam container (`.env.dev` juga sudah berisi nilai itu); `.env.example` tetap `sqlite` untuk jalur tanpa Docker |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Driver session, cache, dan antrean. Dev Docker: queue `redis` (issue #152 — service `redis` di compose, menahan burst event); lokal non-Docker: `database` |
| `REDIS_CLIENT`, `REDIS_HOST`, `REDIS_PORT` | Klien Redis (default `phpredis` — butuh ekstensi PHP `redis` di image app), host (`redis` di Docker), port (`6379`) |
| `FCM_SERVER_KEY` | Server key Firebase Cloud Messaging untuk push notification (wakili variabel yang dibaca `FcmService`) |
| `CCTV_HLS_BASE` | Base URL HLS media server (kosong = preview kamera tidak tampil) |
| `CCTV_HLS_BASE_INTERNAL` | Base URL HLS untuk health check dari dalam container queue (Docker dev: `http://mediamtx:8888`); kosong = fallback ke `CCTV_HLS_BASE` |
| `CCTV_MEDIAMTX_API`, `CCTV_MEDIAMTX_USER`, `CCTV_MEDIAMTX_PASS` | Control API MediaMTX dan kredensialnya (kosong = sinkronisasi path nonaktif); Docker dev memakai `http://mediamtx:9997` (ada di `.env.dev`), jalur tanpa Docker pakai `http://127.0.0.1:9997`. Kredensial juga dirender entrypoint image `mediamtx` ke `authInternalUsers` (issue #151) — Docker dev wajib diisi |
| `CCTV_WEBHOOK_TOKEN` | Token shared webhook MediaMTX: hook `runOnAvailable`/`runOnUnavailable` di container MediaMTX mengirim event ke endpoint internal app (issue #151). Kosong = endpoint menolak semua event |
| `CCTV_MEDIAMTX_RTSP` | Alamat RTSP MediaMTX untuk path turunan (kamera dengan RTSP URL sama) |
| `CCTV_RECONCILE_EVERY_MINUTES` | Cadence rekonsiliasi `cctv:reconcile` dalam menit (default `2`; SLA deteksi kamera mati 2-5 menit, issue #153) |
| `CCTV_REREGISTER_CHUNK` / `CCTV_PROBE_CHUNK` | Budget re-register path hilang per siklus (default `200`) dan ukuran chunk job probe (default `50`) |
| `CCTV_FAILURE_THRESHOLD` / `CCTV_RECOVERY_THRESHOLD` / `CCTV_ALERT_COOLDOWN_MINUTES` | State machine flapping: strike gagal → `offline` (default `3`), strike sukses → `online` (default `1`), cooldown alert per kamera/dapur menit (default `5`) |
| `CCTV_ALERT_AGGREGATE_SECONDS` | Jendela agregasi alert offline per dapur (default `60`; issue #152) — kamera mati bersamaan (burst) terhitung dalam SATU notifikasi "Dapur X: N kamera offline" |
| `CCTV_WEBRTC_BASE` | Base URL WebRTC/WHEP media server (kosong = pemutar hanya HLS) |
| `CCTV_PROBE_TIMEOUT` | Batas waktu probe ffprobe per kamera (detik) |
| `CCTV_FFPROBE` | Nama/path binary ffprobe (kosongkan saja bila `ffprobe` sudah ada di PATH) |

Nilai sensitif seperti `.env`, keystore, dan cookie lokal tidak disertakan dalam repositori. `.env.dev` hanya untuk dev Docker (APP_KEY khusus dev di dalamnya) dan tidak dipakai di produksi.
