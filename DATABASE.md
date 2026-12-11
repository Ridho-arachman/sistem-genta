# DATABASE — Skema & data

**Status**: aktif · 2026-12-12 · DB dev: PostgreSQL `laravel` @ 127.0.0.1:5432

## Prinsip
- PK string ULID (`Str::ulid()`), tanpa auto-increment — **kecuali** `jobs`/`failed_jobs` (sudah diperbaiki jadi bigint auto-increment).
- Waktu lokal `Asia/Jakarta`; semua kolom timestamp `timestamp without time zone`.
- Tidak ada rekaman video; semua data disimpan sebagai record biasa.

## Tabel aktif
| Tabel | PK | Isi utama |
|---|---|---|
| `users` | ULID | `name, email, password(hashed), role(admin/pimpinan/pengawas/kepala_dapur/humas/sdm/organisasi/mitra), registered_by, dapur_id, active_room_id, is_active, must_change_password, created_by/updated_by/deleted_by, deleted_at` (soft deletes) |
| `rooms` | ULID | `kode(unik), nama, tipe(unit_usaha/cabang/departemen), parent_id(hirarki ke rooms), is_active, created_by/updated_by/deleted_by, deleted_at` (soft deletes) |
| `user_room_roles` | composite (`user_id`,`room_id`,`module_id`,`role`) | matriks izin user × room × module × role; `module_id` kode modul (humas, sdm, organisasi, dapur, laporan, users, ...), `role(viewer/editor/admin_unit/superadmin)`, `is_active` |
| `dapurs` | ULID | `nama, alamat, kecamatan, kabupaten_kota, provinsi, map_embed_url, mitra_id, status_verifikasi, room_id` |
| `dapur_user` | composite (`dapur_id`,`user_id`) | pivot assignment pengawas ↔ dapur |
| `cctvs` | ULID | `dapur_id, nama, rtsp_url, status(online/offline/maintenance), section, camera_number, stream_key(ULID, unik-ish), last_checked_at, room_id` — `stream_url` (HLS) dan `web_rtc_url` (WHEP) adalah atribut turunan, bukan kolom |
| `laporans` | ULID | `dapur_id, status, catatan, selfie_photo(path di storage, fallback data URL), latitude/longitude, address, room_id, created_by` |
| `laporan_hasil` | ULID | `laporan_id, indikator, hasil, created_by` (satu baris per indikator) |
| `cctv_anomaly_reports` | ULID | `cctv_id, admin_id, description, room_id` (`severity`/`status` sudah dihapus 2026-12-02) |
| `fcm_tokens` | ULID | `user_id, token, platform, last_used_at` |
| `settings` | ULID | key-value pengaturan aplikasi |
| `personal_access_tokens` | bigint | token Sanctum untuk mobile |
| `password_reset_tokens` | — | token reset password (migrasi bawaan Laravel) |
| `permissions` | int | izin modul (`module.users`, `module.dapur`, `module.cctv`, `module.cctv_anomalies`, `module.reports`, `module.settings`, `module.berita`, `module.pegawai`, `module.organisasi`) — paket `spatie/laravel-permission` |
| `roles` | int | role Spatie (`admin`, `pimpinan`, `pengawas`, `kepala_dapur`, `humas`, `sdm`, `organisasi`, `mitra`) |
| `model_has_permissions` | — | pivot user ↔ permission (model_id string ULID) |
| `model_has_roles` | — | pivot user ↔ role (model_id string ULID) |
| `role_has_permissions` | — | pivot role ↔ permission |
| `beritas` | ULID | `author_id, judul, slug, ringkasan, isi, gambar, status(draft/published), published_at, room_id, created_by/updated_by/deleted_by, deleted_at` (soft deletes) |
| `pegawais` | ULID | `nama, nip, email, jabatan, divisi, unit_organisasi_id, status, room_id, created_by/updated_by/deleted_by, deleted_at` (soft deletes) |
| `unit_organisasi` | ULID | `kode, nama, parent_id, level, room_id, created_by/updated_by/deleted_by, deleted_at` (soft deletes) |
| `program_pembinaan` | ULID | `unit_organisasi_id, nama, deskripsi, tahun, status, room_id, created_by/updated_by/deleted_by, deleted_at` (soft deletes) |
| `pegawai_dapur` | ULID | `pegawai_id, dapur_id, room_id, created_by/updated_by` (pivot pegawai ↔ dapur) |
| `jobs` | bigint | antrean queue |
| `job_batches` | — | batch queue (migrasi bawaan Laravel) |
| `failed_jobs` | bigint | job gagal |
| `cache` | key | cache driver `database` |
| `cache_locks` | — | lock cache (migrasi bawaan Laravel) |
| `sessions` | bigint/ULID | session driver `database` (di `0001_01_01_000001_create_users_table`) |

## Tabel yang sudah dihapus
`absensis` (modul absensi) dan `laporan_photos` — foto laporan kini tinggal di satu kolom `laporans.selfie_photo`.

## Migrasi penting terakhir
Sejak 2026-11-24 migrasi lama dikonsolidasikan ke `database/migrations/` (tanpa schema dump). Efek perubahan terakhir yang masih terasa:
- `cctvs.stream_key` + `last_checked_at` — status kamera diverifikasi scheduler, bukan input manual.
- `jobs`/`failed_jobs` PK → bigint auto-increment (hanya jika tabel kosong).
- Kolom legacy `cctvs.ip_address` dan `cctvs.hls_url` dihapus; `stream_url` turunan `CCTV_HLS_BASE + stream_key` dan `web_rtc_url` turunan `CCTV_WEBRTC_BASE + stream_key` (keduanya atribut model, bukan kolom).
- `dapurs` + `mitra_id` (FK ke users) + `status_verifikasi` (untuk verifikasi dapur mitra).
- `users` + `is_active` (boolean) + `must_change_password` (boolean) untuk onboarding akun divisi.
- Tabel baru: `beritas`, `pegawais`, `unit_organisasi`, `program_pembinaan`, `pegawai_dapur` (semua dengan `created_by`/`updated_by`/`deleted_by` + soft deletes).
- Indeks performa: `laporans(dapur_id,status)`, `laporans(created_by)`, `laporans(created_at)`, `dapur_user(user_id)`.
- Mapping izin default per role (seed idempoten via `PermissionSeeder`): `admin` → semua 9 modul; `pimpinan` → dapur/CCTV/anomali/laporan; `pengawas` → laporan; `kepala_dapur` → dapur/CCTV/pengaturan; `humas` → berita; `sdm` → pegawai; `organisasi` → organisasi; `mitra` → dapur. Modul baru tidak otomatis ke admin; jaring pengaman menolak kondisi sampai 0 akun punya `module.users`.
- **Room-scoping** (arsitektur ruang, unit usaha/cabang/departemen): tabel baru `rooms` (kode unik, tipe `unit_usaha`/`cabang`/`departemen`, `parent_id` hirarki, `is_active`, soft deletes) + `user_room_roles` (PK komposit `user_id + room_id + module_id + role`; role `viewer`/`editor`/`admin_unit`/`superadmin`; `is_active`) + kolom `users.active_room_id` (FK → `rooms`, nullable, `nullOnDelete`, diindeks). Tabel global Spatie (`permissions`, `roles`, dll.) tidak punya `room_id` — izin modul berlaku lintas ruang, pembatas room datang dari matriks `user_room_roles`.
- Kolom `room_id` (FK → `rooms`, nullable, `nullOnDelete`, diindeks) ditambahkan ke 9 tabel data: `beritas`, `pegawais`, `dapurs`, `unit_organisasi`, `laporans`, `cctvs`, `cctv_anomaly_reports`, `program_pembinaan`, `pegawai_dapur`. Tabel turunan/pendukung tidak punya kolom sendiri: `laporan_hasil` ikut room `laporans`-nya; `settings`, `fcm_tokens`, `personal_access_tokens`, `password_reset_tokens` bukan data per room.
- **Backfill sekali jalan** (migrasi `2026_12_12_023047` + `RoomBackfillSeeder`, idempoten): baris `room_id` NULL dipindahkan ke room default `unit-mbg` (dibuat kalau belum ada), dan user tanpa `active_room_id` diarahkan ke room yang sama. Instalasi baru tanpa data lama tidak dibuatkan room oleh backfill. Setelah backfill, baris baru otomatis mendapat `room_id` dari room aktif pembuat (hook `creating` di trait `HasRoomScope`); tanpa auth/room aktif dibiarkan NULL.

## Indeks yang sudah ada
`cctvs` (bawaan), `dapur_user(dapur_id+user_id)`, indeks performa di atas, indeks `room_id` pada 9 tabel data + `users(active_room_id)` + indeks pada `user_room_roles(user_id/room_id/module_id/is_active)`. Belum ada: `laporans(status)` terpisah, indeks pada `created_at` di tabel lain. Catat N+1: sebagian besar list view sudah eager-load; satu mismatch (`admin/dashboard` `->user` vs `createdBy`) sudah diperbaiki.

## Aturan data
- Jangan menghapus data produksi. Pengecualian darurat: rebuild `jobs`/`failed_jobs` saat tabel kosong.
- Sebelum migrasi destruktif, `pg_dump` dulu (`scripts/backup-db.sh`).
- `rtsp_url` boleh berisi token; jangan cetak ke log/page kecuali halaman detail admin.