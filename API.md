# API — Mobile & Web (GENTA)

**Status**: aktif · 2026-12-12

Tidak ada `routes/api.php`. Semua endpoint API berada di `routes/web.php`:

## Web (session, untuk browser)
Semua route web terdokumentasi di `routes/web.php`. Ringkas:
- Auth: `/login`, `/password.*`, `/logout`
- Dashboard: `/dashboard` (redirect per peran)
- Portal: `/portal` (launcher modul, wajib login + `restrict.platform`, menampilkan hanya kartu yang diizinkan)
- Ruang: `GET /room/select` (halaman pilih ruang milik user), `POST /room/switch` (body `room_id`; ganti room aktif, 403 kalau ruang bukan milik user)
- Admin: `admin/*` (role:admin) — dapur, CCTV, anomali, inspeksi, laporan, user, settings, berita, pegawai, organisasi
- Divisi Humas: `humas/berita/*` (role:humas, web-only) — CRUD berita
- Divisi SDM: `sdm/pegawai/*` (role:sdm, web-only) — CRUD pegawai + pivot pegawai-dapur
- Divisi Organisasi: `organisasi/unit/*`, `organisasi/program/*` (role:organisasi, web-only) — CRUD unit organisasi + program pembinaan
- Divisi Mitra: `mitra/dapurs/*` (role:mitra, web-only) — CRUD dapur milik sendiri + status verifikasi
- Pimpinan: `pimpinan/*` (role:pimpinan, read-only, web-only)
- Kepala Dapur: `kepala-dapur/*` (role:kepala_dapur, read-only, mobile-only)
- Pengawas: `pengawas/*` (role:pengawas, mobile-only + `restrict.platform`)
- Auth: `/password/change` (GET/PUT, wajib ganti password untuk `must_change_password`)

Akses tiap modul web difiatikan oleh izin `module.*` (`module.users`, `module.dapur`, `module.cctv`, `module.cctv_anomalies`, `module.reports`, `module.settings`, `module.berita`, `module.pegawai`, `module.organisasi`) yang dikelola lewat Spatie `laravel-permission` dan disinkronkan ke user via Manajemen Pengguna; `users.role` tetap digunakan untuk gate platform dan scope dapur. Di atas izin modul ada dimensi ruang: grup route web terproteksi memakai middleware `room.context` (paksa room aktif) + `room.access` (parameter `?room=` harus milik user), dan query model data dibatasi `RoomScope` ke `room_id = users.active_room_id`. API mobile (`/api/mobile`, Sanctum) tidak berubah — rute & controller-nya sama; tidak ada endpoint room khusus di mobile.

Rate limit (cache `database`, tanpa Redis): endpoint kredensial (`/login`, `/forgot-password`, `/reset-password`, ganti profil/password) pakai limiter `auth` — 5/menit per IP dan 30/menit per email untuk guest, 5/menit per user untuk yang sudah login. Endpoint `/api/mobile/*` pakai limiter `mobile` — 30/menit per user. Semua rute web yang dilindungi autentikasi pakai limiter `web` — 60/menit per user per rute.

## Mobile (`/api/mobile`, Sanctum `Bearer`)
| Method | Path | Controller | Fungsi |
|---|---|---|---|
| POST | `/api/mobile/fcm-token` | `Api\MobileController@storeFcmToken` | simpan/update token FCM device |
| POST | `/api/mobile/absensi/auto-checkin` | `Api\MobileController@autoCheckin` | check-in via geofence (sekarang membuat `Laporan`) |

## Web route baru (divisi modules)
| Prefix | Role | Modul | Route name prefix |
|---|---|---|---|
| `humas/berita` | humas | Berita | `humas.berita.*` |
| `sdm/pegawai` | sdm | Pegawai | `sdm.pegawai.*` |
| `organisasi/unit` | organisasi | Unit Organisasi | `organisasi.unit.*` |
| `organisasi/program` | organisasi | Program Pembinaan | `organisasi.program.*` |
| `mitra/dapurs` | mitra | Dapur Mitra | `mitra.dapurs.*` |
| `admin/users` | admin | User Management (include divisi roles + is_active + must_change_password) | `admin.users` |

## Konvensi
- Response: biasanya redirect (web) atau JSON (mobile). Tidak ada format envelope standar; mobile mengikuti controller.
- Auth mobile: `Authorization: Bearer <token>` (Personal Access Token, abilities default).
- Validation: FormRequest manual di controller; tidak ada API Resource class (konvensi proyek ini).
- Tidak ada versioning (`/api/v1/*`) — satu versi aktif.
- **Rate limiting API** aktif pada `/api/mobile/*` — 30/menit per user (limiter `mobile`).

## Error model mobile
- 401 (token tidak valid/expired) → aplikasi menampilkan halaman login ulang.
- 422 (validation) → error message per field.
- 429 → terlalu banyak percobaan (RateLimitExceeded), dengan header `Retry-After`. Berlaku untuk `/login`, `/forgot-password`, `/reset-password`, ganti profil/password, dan `/api/mobile/*`.
