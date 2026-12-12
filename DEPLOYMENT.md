# Deployment produksi (Dokploy Compose)

Runbook deploy sistem-genta ke VPS 2GB memakai **Docker Compose** lewat **Dokploy**
(pengganti Docker Desktop di dev; Kubernetes tidak dipakai).

Status langkah VPS: **belum dieksekusi** — bagian ini dijalankan saat deploy ke VPS.
Yang sudah diverifikasi di mesin dev: build kedua target image, `docker compose up`
dev (app/vite/postgres/queue/scheduler), config combo dev & prod, suite pest + pint.

## Arsitektur singkat

- Satu image `genta-app:prod` (`docker build --target prod -t genta-app:prod .` dari
  root repo): nginx + php-fpm + supervisor (queue:work `--tries=3 --timeout=200` +
  schedule:work) dalam **satu container** di port **8080**, user non-root `www-data`,
  healthcheck ke `/up`.
- Satu service compose `app` (fondasi `docker-compose.yml` + `docker-compose.prod.yml`).
  Pemisahan service queue/scheduler tidak dipasang karena image prod sudah
  menjalankannya via supervisor; **shortcut: pemisahan service untuk scaling
  horizontal menyusul bila diperlukan**.
- Config **env-only**: tidak ada file `.env` di image; nilai dibaca dari ENV
  container saat boot (`genta-entrypoint.sh`: package:discover + config:cache +
  view:cache).
- Postgres: **Postgres one-click Dokploy**, bukan service di compose stack.
  Redis tidak dipasang (cache/session/queue memakai database).

## Prasyarat VPS

- VPS 2GB RAM + swap 2GB (permanen: `fallocate -l 2G /swapfile && chmod 600
  /swapfile && mkswap /swapfile && swapon /swapfile`, lalu entri fstab).
- Docker Engine + Compose plugin terpasang.
- Dokploy terpasang; panel hanya dijaga lewat **Tailscale** (jangan expose 3000
 ke publik).
- Domain mengarah ke Cloudflare (proxy oranye).

## 1. Compose Application dari repo

Di Dokploy: **New Application → Compose**:

- Source: git repo ini, branch `feature/sso`.
- Compose files: `docker-compose.yml` + `docker-compose.prod.yml` (kedua file;
  ekuivalen perintah: `docker compose -f docker-compose.yml -f
  docker-compose.prod.yml up -d --build`).
- Port internal container: `8080` (jangan terbitkan 8080 ke host — Traefik yang
  menujuinya).

### ENV wajib (UI Dokploy → Environment)

Template checklist-nya ada di `.env.production.example` (root repo, di-commit; semua nilai sengaja kosong = daftar yang wajib diisi). Nilai asli hanya diisi lewat panel Dokploy — tidak ada `.env` di repo maupun image.

| Variabel | Contoh | Catatan |
|---|---|---|
| `APP_KEY` | `base64:...` | dari `.env` lokal (`php artisan key:generate --show`) |
| `APP_ENV` | `production` | default compose |
| `APP_DEBUG` | `false` | default compose |
| `APP_URL` | `https://genta.example.com` | domain publik |
| `DB_CONNECTION` | `pgsql` | default compose |
| `DB_HOST` / `DB_PORT` | `pgenta` / `5432` | dari panel Postgres Dokploy |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | ... | dari panel Postgres Dokploy |
| `CACHE_STORE` / `SESSION_DRIVER` / `QUEUE_CONNECTION` | `database` | default compose; tanpa Redis |
| `CCTV_MEDIAMTX_API` / `CCTV_HLS_BASE` / `CCTV_WEBRTC_BASE` | ... | CCTV menyusul di issue terpisah; boleh kosong dulu |

Catatan `DATABASE_URL`: config aplikasi membaca `DB_*` (dan `DB_URL` kalau diset),
bukan `DATABASE_URL`. Kalau panel Postgres Dokploy memberi string URL, petakan
ke `DB_*` atau set `DB_URL`.

## 2. CHECKPOINT jaringan: compose app ↔ Postgres Dokploy (wajib divalidasi)

Postgres one-click Dokploy hidup di network Docker-nya sendiri; stack compose app
tidak otomatis bisa melihatnya. Pilih salah satu pola dan **buktikan jalan**:

- **Pola A — external network:** attach service `app` (atau seluruh stack) ke
  network milik Postgres, lalu akses lewat nama container Postgres.
- **Pola B — host-port internal:** Postgres menerbitkan port hanya di
  `127.0.0.1:5432` host, `DB_HOST=host.docker.internal` (tambahkan
  `extra_hosts: ["host.docker.internal:host-gateway"]` bila diperlukan).

Bukti minimal sebelum issue ditutup: `docker compose exec app php artisan
migrate --force` sukses dan `php artisan db:show` menampilkan koneksi Postgres
Dokploy. Baris ini diisi hasil pola terpilih setelah deploy VPS:

- Pola terpilih: **…………** (diisi saat deploy VPS)
- Tanggal validasi: **…………**

## 3. Domain + TLS

Traefik yang jadi reverse proxy (dikelola Dokploy): set domain untuk aplikasi di
UI Dokploy; Traefik otomatis menerbitkan sertifikat Let's Encrypt dan meneruskan
trafik ke container app:8080. Tidak perlu ingress/manifest tambahan di repo.

## 4. Keamanan

- Panel Dokploy + Uptime Kuma **hanya via Tailscale** — tidak diterbitkan ke
  publik.
- Firewall VPS: **hanya izinkan rentang IP Cloudflare** ke port 80/443
  (daftar resmi: https://www.cloudflare.com/ips/), sisinya (termasuk 22) dibatasi
  sesuai kebijakan akses. Dengan proxy Cloudflare aktif, origin tidak perlu
  menerima trafik publik langsung.
- Secret hanya lewat ENV UI Dokploy; tidak ada `.env` di repo maupun image.

## 5. Backup Postgres (pg_dump terjadwal)

Contoh cron harian di host VPS (sesuaikan nama container Postgres dari Dokploy):

```bash
# /etc/cron.d/genta-pg-backup — dump harian 02:15, simpan 14 hari
15 2 * * * root docker exec $(docker ps --filter name=postgres --format '{{.Names}}' | head -1) \
  pg_dump -U "$POSTGRES_USER" "$POSTGRES_DB" | gzip > /var/backups/genta-$(date +\%F).sql.gz
30 2 * * * root find /var/backups -name 'genta-*.sql.gz' -mtime +14 -delete
```

Restore:

```bash
gunzip -c /var/backups/genta-YYYY-MM-DD.sql.gz | \
  docker exec -i <container-postgres> psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"
```

## 6. Monitoring (Uptime Kuma via template Dokploy)

| Monitor | Jenis | Konfigurasi |
|---|---|---|
| App hidup | HTTP(s) | `https://<domain>/up` — harus 200 |
| Scheduler jalan | Push | cron 5 menit: `docker compose exec -T app supervisorctl status scheduler \| grep -q RUNNING && curl -fsS "$KUMA_PUSH_SCHEDULER" \|\| curl -fsS "$KUMA_PUSH_SCHEDULER?status=down"` |
| Antrean tidak menumpuk | Push | cron 5 menit: `docker compose exec -T app php artisan queue:monitor default --max=100 && curl -fsS "$KUMA_PUSH_QUEUE" \|\| curl -fsS "$KUMA_PUSH_QUEUE?status=down"` |
| Disk | Server | monitor disk bawaan Uptime Kuma (agent) |

Catatan: scheduler `CctvHealthCheck` tetap berjalan dan akan melaporkan kamera
unreachable sampai stack CCTV (MediaMTX) hadir — perilaku benar, bukan bug.

## 7. Aksi owner (di luar runbook deploy)

- Repo dev pindah `D:` → filesystem ext4 WSL (`~/Coding/sistem-genta`) supaya
  bind-mount + `vendor/`/`node_modules/` di named volume dapat I/O cepat.
- Cabang repo: base `master`, kerja gabungan di `feature/sso`; push hanya ke
  `feature/sso`, merge ke `master` oleh pemilik repo.

## Referensi

- Dev lokal: [README.md](README.md) (bagian Dev Docker) dan [docker/README.md](docker/README.md).
- Image & proses in-image: komentar di `Dockerfile`, `entrypoint.sh`, `supervisord.conf`.