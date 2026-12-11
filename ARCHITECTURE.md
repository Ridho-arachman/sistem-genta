# ARCHITECTURE — GENTA Pangan Banten

**Status**: aktif · 2026-12-10

## Topologi aliran data

```
CCTV dapur (RTSP, port 554, IP publik per dapur)
        │  pull on-demand (sourceOnDemand)
        ▼
MediaMTX di server pusat ──► WHEP (:8889/<stream_key>/whep) dulu, fallback HLS (:8888/<stream_key>/index.m3u8) ──► Browser pengawas/admin (hls-player.js)
        ▲
        └─ Control API (:9997) ◄── Laravel (MediaMtxClient)

CctvHealthCheck (tiap menit, per dapur: MediaMTX ready + HLS playlist dulu, ffprobe sebagai fallback) ──► status cctvs ──► FCM alert
Laravel (web + /api/mobile via Sanctum) ──► PostgreSQL (jobs/cache/sessions juga di DB)
```

Tidak ada rekaman; tidak ada broadcasting/WebSocket; tidak ada `routes/api.php` (routes mobile di `web.php`, prefix `/api/mobile`, middleware `auth:sanctum`).

## Lapisan aplikasi

| Lapisan | Lokasi | Catatan |
|---|---|---|
| Routing | `routes/web.php` | Semua route + Sanctum di sini; tidak ada `api.php` |
| Controller | `app/Http/Controllers/*` | AdminController, DashboardController, DapurController, CctvController, InspeksiController, LaporanController, CctvAnomalyReportController, BeritaController, PortalController, MitraDapurController, Api\MobileController, Auth\AuthController |
| Model | `app/Models/*` | ULID string PK (`keyType=string`, `incrementing=false`); tabel `jobs`/`failed_jobs` sudah bigint auto-increment |
| Policy | `app/Policies/*` | Berita, CctvAnomalyReport, Dapur, Laporan, Pegawai, PegawaiDapur, ProgramPembinaan, UnitOrganisasi |
| Service | `app/Services/*` | CsvExport, FcmService, MediaMtxClient, RtspProbe |
| Job | `app/Jobs/*` | CctvHealthCheckJob, CctvAlertJob |
| Command | `app/Console/Commands/*` | CctvHealthCheck (tiap menit) |

## Boundary peran & otorisasi modul
- `role:<nama>` (`App\Http\Middleware\RoleMiddleware`) + `restrict.platform` (`App\Http\Middleware\RestrictPlatformAccess`): `pengawas` & `kepala_dapur` hanya lewat aplikasi mobile Capacitor, `admin` & `pimpinan` hanya lewat web/desktop, `humas`/`sdm`/`organisasi`/`mitra` hanya lewat web/desktop. Ini adalah gatekeeper platform (tidak berubah).
- **Izin modul (Spatie `laravel-permission`)**: akses ke tiap modul web difiatkan lewat permission `module.*` (`module.users`, `module.dapur`, `module.cctv`, `module.cctv_anomalies`, `module.reports`, `module.settings`, `module.berita`, `module.pegawai`, `module.organisasi`), bukan sekadar role. Tabel `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions` ditambahkan via migrasi paket. `users.role` tetap dipakai untuk identitas/platform & scope dapur; permission dipakai untuk gate masuk modul.
- Portal launcher (`GET /portal`): wajib login + `restrict.platform`, menampilkan hanya kartu modul yang diizinkan (`Gate::allows('module.*')`). Klik kartu → login jika belum → `redirect()->intended()` ke modul tujuan; tanpa izin → 403.
- Shell web (admin & pimpinan, `admin.layouts.app`) bergaya portal: tanpa sidebar — header atas `x-portal-header` (logo, pengalih modul dropdown, menu akun) + subnav pill horizontal yang difilter izin `module.*`; halaman `/portal` memakai shell yang sama. Layout mobile (pengawas/kepala-dapur) tidak berubah.
- Dashboard peran (web): `admin` & `pimpinan` → `/portal` (pintu tunggal); `kepala-dapur` → `kepala-dapur.dashboard`; `pengawas` → mobile/web terbatas; `humas`/`sdm`/`organisasi`/`mitra` → `/portal` (launcher modul mereka).

**Mapping izin default per role** (seed idempoten via `PermissionSeeder`):
- `admin`: semua 9 modul (`module.users`, `module.dapur`, `module.cctv`, `module.cctv_anomalies`, `module.reports`, `module.settings`, `module.berita`, `module.pegawai`, `module.organisasi`).
- `pimpinan`: `module.dapur`, `module.cctv`, `module.cctv_anomalies`, `module.reports`.
- `pengawas`: `module.reports` (scope dapur tetap lewat `dapur_user`/`kabupaten_kota`).
- `kepala_dapur`: `module.dapur`, `module.cctv`, `module.settings`.
- `humas`: `module.berita`.
- `sdm`: `module.pegawai`.
- `organisasi`: `module.organisasi`.
- `mitra`: `module.dapur` (dibatasi policy Mitra — hanya dapur milik sendiri).
- Modul baru nanti **tidak otomatis** diberikan ke admin; admin memberikan izin secara eksplisit lewat Manajemen Pengguna. Jaring pengaman: sistem menolak kondisi sampai 0 akun punya `module.users`.

## Keputusan arsitektur
Bagian "Keputusan" di `TASKS.md`. Ringkasan keputusan terpenting:
1. Pull (bukan push) RTSP; `sourceOnDemand` agar kamera idle tidak mengonsumsi bandwidth/NVR-CPU.
2. URL player diturunkan dari `stream_key`: WHEP (`CCTV_WEBRTC_BASE`) dipakai lebih dulu, HLS (`CCTV_HLS_BASE`) jadi fallback (tidak disimpan di DB; kolom `hls_url`/`ip_address` dihapus).
3. Queue driver database (tidak perlu Redis); `retry_after` 300 > timeout job 180.
4. Tidak ada microservice; satu Laravel monolith.
5. Struktur URL room: session-based (Opsi B) untuk MVP — URL modul tidak memuat room (`/humas/berita`); room aktif disimpan di session (`active_room_id`), diganti lewat route `room.switch`. Alasan: URL lebih bersih dan lebih mudah diimplementasikan; sudah berjalan penuh — `RoomScope` (trait `HasRoomScope`) membatasi query per room aktif, switcher dropdown di header `x-portal-header`, kartu room + stats di portal. Opsi A (URL prefix `/room/{room}/...`, mis. `/room/unit-mbg/humas/berita`) dicatat untuk fase lanjut bila deep-linking per room diperlukan.

## Skala
400 dapur × 5 kamera = 2.000 probe / menit ≈ **33,3 probe/detik**. `Schedule::withoutOverlapping()` mencegah tumpang tindih; butuh banyak worker kalau probe sering kena timeout 8 detik.

## Runtime & layanan eksternal

Disinkronkan dari `TRD.md` (dihapus, isi digabung ke sini).

**Runtime**
| Komponen | Versi / pilihan |
|---|---|
| PHP | composer `^8.3`; mesin dev 8.5.12 |
| Laravel | `^13.17` |
| Database | PostgreSQL (dev `laravel`) |
| Queue / cache / session | driver `database` (tabel `jobs`, `failed_jobs`, `cache`, `sessions`) |
| Redis | tidak dipakai |
| Web server | `php artisan serve` (dev) → nginx (prod, belum) |
| Bundler frontend | Vite (`laravel-vite-plugin`) + Tailwind v4 + daisyUI 5 |
| Mobile | Capacitor (`@capacitor/geolocation`) |

**Paket penting**
`laravel/sanctum` (token mobile), `spatie/laravel-permission` (izin modul), `laravel/boost`, `laravel/tinker`, `laravel/pail` (dev), `pestphp/pest` (dev), `laravel/pint` (dev), `barryvdh/laravel-dompdf`, `intervention/image`. **Tidak ada**: `laravel/pulse`, `telescope`, `reverb`, `horizon`, Excel package apa pun (export pakai writer manual di `app/Exports`).

**Layanan eksternal**
- **MediaMTX v1.21+** — Control API `POST /v3/config/paths/replace/{name}`, `DELETE /v3/config/paths/delete/{name}`; HLS dipublikasikan di `http://<host>:8888`, `sourceOnDemand: yes`.
- **ffprobe** — health check RTSP (nyata, bukan TCP-connect; TCP tidak mendeteksi token kedaluwarsa/401).
- **FCM** — notifikasi mobile (lihat `app/Services/FcmService.php`).
- **Geolocation** — perhitungan geofence (Haversine) berjalan di aplikasi mobile, bukan di server; API mobile hanya menerima lat/long hasil trigger geofence.

**Target infrastruktur produksi**
Satu server pusat: nginx → php 8.3 + Postgres, queue workers (±10), scheduler, MediaMTX. Dapur: CCTV di belakang NAT dengan port-forward 554 → IP publik per dapur; tanpa VPN untuk produksi. HTTPS wajib (lihat `SECURITY.md`).

**Aturan & batas**
- Tidak menyimpan token RTSP asli di doc/repo (`.env` only).
- Health check hanya mengubah status saat transisi `online↔offline`; `maintenance` tidak ditimpa; alert hanya pada transisi.
- `jobs` & `failed_jobs` PK sudah auto-increment.
- Zona waktu: `Asia/Jakarta` (WIB).