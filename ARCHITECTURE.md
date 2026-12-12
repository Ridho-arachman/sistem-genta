# ARCHITECTURE — GENTA Pangan Banten

**Status**: aktif · 2026-12-12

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
| Controller | `app/Http/Controllers/*` | AdminController, DashboardController, DapurController, CctvController, InspeksiController, LaporanController, CctvAnomalyReportController, BeritaController, PortalController, MitraDapurController, RoomController, Api\MobileController, Auth\AuthController |
| Model | `app/Models/*` | ULID string PK (`keyType=string`, `incrementing=false`); tabel `jobs`/`failed_jobs` sudah bigint auto-increment. `Room` + `UserRoomRole` ikut pola yang sama |
| Middleware | `app/Http/Middleware/*` | RoleMiddleware, RestrictPlatformAccess, MustChangePasswordMiddleware, EnsureRoomContext (alias `room.context`), ValidateRoomAccess (alias `room.access`) |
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

## Arsitektur room-scoped (unit usaha / cabang / departemen)

Satu instance melayani banyak unit/cabang dengan **room-scoping**: bukan tenant terpisah, tapi isolasi data per ruang di tingkat query + otorisasi. Izin menjadi matriks 3D **user × module × room** (role per kombinasi: `viewer` < `editor` < `admin_unit` < `superadmin`), disimpan di tabel `user_room_roles` (PK komposit `user_id + room_id + module_id + role`). Room aktif user disimpan di `users.active_room_id` (+ session, Opsi B — lihat keputusan #5).

```
Matriks izin 3D (user × module × room) — tabel user_room_roles:

 user \ room        unit-mbg                      cabang-serang
                    module   role                 module   role
 pimpinan           laporan  viewer               laporan  viewer
                    dapur    viewer
 humas              humas    admin_unit           humas    viewer
 superadmin         lintas room (bypass RoomScope + policy, semua dicatat log)

 Hierarki role (canInRoom): viewer < editor < admin_unit < superadmin
 (role yang diminta dipenuhi oleh role setara atau lebih tinggi)
```

Alur room scope per request:

```
Request (auth + restrict.platform + room.context + room.access)
        │
        ▼
users.active_room_id ── null ──► redirect GET /room/select (pilih room; role admin bebas)
        │ ada
        ▼
Model ber-HasRoomScope ──► RoomScope: WHERE room_id = active_room_id
        │  (Berita, Pegawai, Dapur, UnitOrganisasi, Laporan, Cctv,
        │   CctvAnomalyReport, ProgramPembinaan, PegawaiDapur)
        ├── superadmin ──► lewati filter + Log::info (jejak audit)
        └── belum pilih room ──► whereRaw('1 = 0') → 0 baris (fail-closed)
        ▼
Policy modul (canInRoom module+role di room aktif) ── tak ada baris user_room_roles ──► 403 (fail-closed)
```

| Komponen | Lokasi | Peran |
|---|---|---|
| `rooms` | tabel | unit usaha/cabang/departemen: `kode` unik, `tipe`, `parent_id` (hirarki), `is_active`, soft deletes |
| `user_room_roles` | tabel | matriks user × room × module × role + `is_active` |
| `RoomScope` / `HasRoomScope` | `app/Scopes`, `app/Traits` | global scope per model data: query dibatasi ke room aktif; superadmin bypass + log; belum pilih room → 0 baris |
| `AuthorizesRoom` / `canInRoom()` | `app/Policies/Concerns` | keputusan user + room + module + role untuk policy (Berita, Pegawai, Dapur, UnitOrganisasi, ProgramPembinaan); fail-closed |
| `EnsureRoomContext` | middleware `room.context` | paksa user punya room aktif; tanpa → redirect `room.select`; role admin bebas |
| `ValidateRoomAccess` | middleware `room.access` | parameter `?room=`/route `room` harus room milik user, kalau tidak 403 |
| `RoomController` | `app/Http/Controllers` | `room.select` (kartu ruang milik user) + `room.switch` (ganti room aktif, 403 kalau bukan milik user) |

**Portal kartu ruang** (`PortalController::allRooms()`): setiap kartu menampilkan modul + role yang dimiliki user di room tersebut plus statistik ringkas (berita/pegawai/dapur/unit organisasi, `groupBy room_id`, dibatasi room milik user). Pengalih room di header `x-portal-header` muncul kalau user punya > 1 room atau role admin.

**Room-scoped penuh (isu #103)**: `laporan` & `cctv_anomaly_reports` sudah punya kolom `room_id` + RoomScope, dan policy-nya (`LaporanPolicy`, `CctvAnomalyReportPolicy`) kini juga room-scoped lewat `AuthorizesRoom`. Isolasi lintas-room tetap dijaga lapis `RoomScope` — detail data room lain → 404 — plus fail-closed di level policy.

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
| Web server | dev: `php -S` langsung di container (router `server.php` dari `public/`; `php artisan serve` tidak dipakai karena child prosesnya hanya mewarisi env minimal — lihat #107); prod: nginx + php-fpm + supervisor in-image (#104) |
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