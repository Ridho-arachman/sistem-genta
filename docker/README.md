# Docker (dev) — Docker Compose

Mode dev memakai Docker Compose. Deploy prod memakai Dokploy Compose — lihat [`DEPLOYMENT.md`](../DEPLOYMENT.md).

## Struktur

```text
repo/
├── Dockerfile                     # multi-stage (base/dev/builder/prod), dipakai compose
├── entrypoint.sh                  # entrypoint prod: package:discover + cache + supervisord
├── supervisord.conf               # proses in-image prod: php-fpm, nginx, queue, scheduler
├── opcache.ini                    # konfigurasi opcache image prod
├── docker-compose.yml             # fondasi: satu service app (dev & prod)
├── docker-compose.override.yml    # dev (otomatis): app serve, queue, scheduler, vite, postgres
├── docker-compose.prod.yml        # prod (Dokploy Compose Application), port 8080
├── docker/
│   ├── mediamtx.yml               # konfigurasi media server CCTV (stack CCTV issue terpisah)
│   └── nginx/default.conf         # konfigurasi nginx image prod (listen 8080)
```

Dev dan prod memakai kombinasi file yang berbeda:

```bash
# Dev: override ikut otomatis, jalankan dari root repo
docker compose up -d --build

# Prod (Dokploy):
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
```

## Menjalankan (dev)

Jalankan semua perintah dari **root repo**. Override dev membaca `.env.dev` root repo (di-commit, dev-safe) lewat `env_file`, jadi tidak perlu flag `--env-file`; interpolasi `${...}` (mis. `DB_DATABASE`) tetap bisa diberi nilai shell bila mau menimpa default `genta`.

```bash
docker compose up -d --build
docker compose exec app sh
```

`exec app sh` membuka shell di container; dari situ jalankan `php artisan migrate --force`, `php artisan db:seed`, dll. Buka `http://<IP LAN di APP_URL>:8000` (mis. `http://192.168.101.6:8000`).

Mode Docker dev **tidak perlu file `.env`** — nilainya sudah ada di `.env.dev` yang di-commit. Kalau butuh nilai sendiri (mis. `APP_KEY` hasil `php artisan key:generate --show` di host), ubah baris itu di `.env.dev` lokal — perubahan itu tidak usah di-commit. Compose menimpa `DB_CONNECTION=pgsql`, `DB_HOST=postgres`, `DB_PORT=5432`, dan kredensial `DB_*` di dalam container; nilai lain tetap dibaca dari `.env.dev`. Container `app` menjalankan `composer install` + `php artisan migrate --force` (tanpa `--seed`) saat boot, setelah Postgres sehat.

Service yang ikut jalan: `app` (`:8000`), `queue` (`queue:listen`), `scheduler` (`schedule:work`), `vite` (`:5173`), dan `postgres`. MediaMTX/CCTV belum masuk stack compose ini — menyusul di issue terpisah; konfigurasinya (`docker/mediamtx.yml`) tetap ada.

## Hot reload

Source repo di-bind-mount ke `/app`. Vite jalan sebagai service `vite` dan menulis `public/hot` ke source yang sama, jadi `@vite` otomatis mengambil aset dari `http://<IP LAN di APP_URL>:5173`. **Tidak perlu `npm run dev` di host** dan tidak perlu `npm run build` / `docker build` ulang saat CSS, Blade, atau JS berubah.

Named volume `genta-vendor` (`/app/vendor`) dan `genta-node-modules` (`/app/node_modules`) dipakai supaya dependency hasil install di Linux tidak ditimpa folder Windows dari host. Saat pertama jalan, container `app` mengisi `genta-vendor` via `composer install` dan `vite` mengisi `genta-node-modules` via `npm ci`.

Kalau IP WiFi dipakai untuk akses dari Android, tetap ubah `APP_URL` di `.env.dev` (lokal, tanpa commit) dan `capacitor.config.json` sesuai panduan di README root — `vite.config.js` membaca host dari `APP_URL`.

## Operasi

```bash
docker compose ps
docker compose logs -f app vite
docker compose exec app php artisan queue:retry all

# Matikan: data Postgres aman di named volume
docker compose down

# Buang data DB juga (hati-hati)
docker compose down -v
```