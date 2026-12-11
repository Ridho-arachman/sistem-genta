# SECURITY — Keamanan

**Status**: aktif · 2026-12-12

## Autentikasi & sesi
- Session (web) + Sanctum (mobile). `BCRYPT_ROUNDS=12`. Session driver `database`.
- **Rate limiting** (cache `database`, tanpa Redis):
  - Endpoint kredensial (`/login`, `/forgot-password`, `/reset-password`, ganti profil/password): limiter `auth` — 5/menit per IP dan 30/menit per email untuk guest; 5/menit per user untuk yang sudah login. Batas per email mencegah penyerang dari banyak IP menarget satu akun.
  - API mobile (`/api/mobile/*`): limiter `mobile` — 30/menit per user.
  - Semua rute web terproteksi: limiter `web` — 60/menit per user per rute.
- Password reset token standar Laravel (`password_reset_tokens`).
- Soft delete user; `Auth::attempt` menolak `trashed()` dengan pesan generik "Email atau password salah" (tidak membedakan email tidak ada vs akun nonaktif, mencegah email enumeration). Gagal login dicatat ke `Log::warning('Login gagal')` dengan email + IP.
- **Onboarding akun divisi**: admin membuat akun divisi → field `is_active` (nonaktif = tidak bisa login) + `must_change_password` (wajib ganti password saat login pertama). Undangan via email berisi link reset password (Laravel password broker), **tidak ada password plaintext** di UI/log. Middleware `must.change.password` mengunci akses ke route lain sampai ganti password. Akun nonaktif (`is_active=false`) ditolak login dan sesi dicabut.

## Otorisasi
Middleware `role:<admin|pimpinan|pengawas|kepala_dapur|humas|sdm|organisasi|mitra>` (`RoleMiddleware`) + `canAccessDapur()` (untuk detail dapur/CCTV) + `room.context` (`EnsureRoomContext`) + `room.access` (`ValidateRoomAccess`) untuk konteks ruang. Alias `role:divisi` mencakup keempat peran divisi (humas/sdm/organisasi/mitra). Policy: `LaporanPolicy`, `CctvAnomalyReportPolicy`. Tidak ada auto-superadmin: admin tetap harus melewati route yang didaftarkan.

### Izin modul (SSO-modul)
Akses ke tiap modul web difiatkan oleh izin `module.*` (`module.users`, `module.dapur`, `module.cctv`, `module.cctv_anomalies`, `module.reports`, `module.settings`, `module.berita`, `module.pegawai`, `module.organisasi`) via Spatie `laravel-permission`, bukan sekadar role. Portal (`/portal`) menampilkan hanya kartu yang diizinkan; akses ke route modul tanpa izin → 403. `users.role` tetap digunakan untuk gate platform dan scope dapur.

#### Matriks role × modul × data

| Role | Modul | Data yang bisa dilihat | Gate |
|------|-------|----------------------|------|
| admin | Semua modul | Semua data semua modul | `can()` policy + `module.*` |
| pimpinan | dapur, cctv, cctv_anomalies, reports | Semua dapur, semua CCTV, semua laporan | `can()` policy + `module.*` |
| pengawas | reports | Laporan yang dibuat sendiri + dapur yang diassign | `can()` policy + `canAccessDapur()` |
| kepala_dapur | dapur, cctv, settings | Dapur sendiri, CCTV dapur sendiri | `can()` policy + `canAccessDapur()` |
| humas | berita | Berita yang dibuat sendiri + berita published | `BeritaPolicy` + status published |
| sdm | pegawai | Semua pegawai + relasi pegawai-dapur | `PegawaiPolicy` + `PegawaiDapurPolicy` |
| organisasi | organisasi | Semua unit organisasi + program pembinaan | `UnitOrganisasiPolicy` + `ProgramPembinaanPolicy` |
| mitra | dapur | Dapur milik mitra sendiri saja | `DapurPolicy` + `canAccessDapur()` + `scopeForUser()` fail-closed |

### Matriks role × module × room (4D)

Di atas matriks role × modul × data, hak akses dicatat per **ruang**: tabel `user_room_roles` menyimpan kombinasi user × room × module × role, dengan hierarki `viewer` < `editor` < `admin_unit` < `superadmin` (`canInRoom()` menerima role setara atau lebih tinggi). Grant default (`UserRoomRoleSeeder`, idempoten):

| Role `users` | Module × role per room (grant default) |
|---|---|
| admin | users × superadmin (lintas room) |
| pimpinan | laporan, dapur, organisasi, cctv × viewer |
| pengawas | laporan × editor, dapur × viewer |
| kepala_dapur | dapur × viewer |
| humas | humas × admin_unit |
| sdm | sdm × admin_unit |
| organisasi | organisasi × admin_unit |
| mitra | dapur × editor |

Policy model data (`BeritaPolicy`, `PegawaiPolicy`, `DapurPolicy`, `UnitOrganisasiPolicy`, `ProgramPembinaanPolicy`) memakai trait `AuthorizesRoom::canInRoom()`; record harus milik room aktif user (`belongsToActiveRoom()`). Room aktif user disimpan di `users.active_room_id` (+ session) dan hanya bisa diganti lewat `POST /room/switch` untuk room yang dimilikinya.

#### Fail-closed per room
- Tanpa baris `user_room_roles` aktif yang cocok (user + room + module + role) → policy false → 403. Tidak ada implicit allow.
- `RoomScope` (global scope di semua model data): user tanpa `active_room_id` → `whereRaw('1 = 0')` → 0 baris, bukan semua data; query lainnya dibatasi `room_id = active_room_id`.
- Room yang tidak dimiliki user (parameter `?room=`, route `room`, atau `POST /room/switch`) → 403 (`ValidateRoomAccess`, `RoomController@switch`).
- Membuka detail data milik room lain → tidak lolos `RoomScope` → 404; isolasinya di lapis query, bukan mengandalkan policy.

#### Superadmin bypass + jejak audit
- Superadmin = `users.role = 'admin'` atau punya baris `user_room_roles` aktif dengan role `superadmin` (definisi tunggal `User::isSuperadmin()`).
- Superadmin melewati `RoomScope` dan semua cek policy room-scoped; **setiap bypass dicatat** `Log::info` (`user_id`, model/policy, `module`, `room_id`) sebagai jejak audit.
- Middleware `room.context`/`room.access` hanya memberi bypass role `admin`; user dengan baris `superadmin` di `user_room_roles` tetap butuh room aktif yang dimiliki (akses room lain diverifikasi `hasAccessToRoom`).
- `laporan` & `cctv_anomaly_reports` kini room-scoped penuh di level policy (`LaporanPolicy`, `CctvAnomalyReportPolicy` memakai `AuthorizesRoom`, isu #103); isolasi lintas-room tetap dijaga `RoomScope` — detail data room lain → 404. Pengawas hanya boleh `view` laporan buatan sendiri (aturan kepemilikan di level policy).

#### Kebijakan fail-closed
- `Dapur::scopeForUser()`: user tanpa role yang dikenali (bukan admin/pimpinan/mitra/kepala_dapur/pengawas) menerima `whereIn('id', [])` → 0 baris, bukan semua.
- User mitra hanya melihat dapur tempat `mitra_id` cocok dengan ID user mereka.
- User tanpa izin modul (`module.*`) → 403 pada semua route modul tersebut.
- API publik hanya menampilkan data dengan status `published`.

### Peran divisi SSO
Role `humas` → `module.berita`, `sdm` → `module.pegawai`, `organisasi` → `module.organisasi`, `mitra` → `module.dapur` (dibatasi policy Mitra). Keempat role divisi hanya boleh mengakses web/desktop; `pengawas`/`kepala_dapur` tetap mobile-only dan `admin`/`pimpinan` tetap web-only.

### Jaring pengaman
Sistem menolak perubahan yang membuat tidak ada satu pun akun dengan izin `module.users` (minimal satu admin yang dapat mengelola pengguna). Modul baru tidak otomatis melekat ke admin — harus diberi izin secara eksplisit. Cache izin Spatie dibersihkan (`cache:clear`) saat deploy/update permission agar tidak basi.

## Data & input
- Eloquent (parameterisasi) untuk semua query. Raw query hanya di health check job (durasi) dan debug sesekali.
- File upload: foto inspeksi/laporan disimpan ke disk privat lalu `selfie_photo` hanya menyimpan path-nya (fallback data URL lama).
- XSS: Blade escape literal; rich text Quill — output dirender dengan `{!! !!}`? **Periksa jika perlu mengizinkan HTML** (belum dikonfirmasi; jangan ubah tanpa audit).
- Mass assignment: `#[Fillable]` explicit + `guarded` default.

## CCTV & jaringan
- Port 554 per dapur di-NAT ke IP publik; isi RTSP URL admin (dengan token bila ada). **Token RTSP tidak disimpan di doc/repo.** `CCTV_MEDIAMTX_USER/PASS` kosong berarti API publik — set auth di produksi.
- HLS preview di-embed ke browser: gunakan `CCTV_HLS_BASE` internal/VPN bila memungkinkan; HLS `hlsAllowOrigins: ['*']` (dilebarkan agar embed bisa lintas domain) — persempit di produksi bila perlu.
- SSRF: fitur fetch URL bebas belum ada; IP allowlist privat ditunda (`docs` keputusan lama) karena akan memutus testing RTSP lokal. **Jangan tambah endpoint "fetch URL" bebas tanpa allowlist.**

## Web & HTTP
- HTTPS (TLS) belum terpasang di domain produksi (lihat `TASKS.md` Tier 1).
- Nginx `security headers` belum diverifikasi (HSTS, X-Content-Type-Options, Referrer-Policy).
- `APP_DEBUG=true` **hanya** di dev. Produksi: `false` + `php artisan config:cache`.

## Dependensi & secret
- `.env` gitignored. `.env.example` tidak berisi nilai rahasia.
- `composer audit` / `npm audit` dianjurkan sebelum rilis (belum terjadwal di CI).
- Personal Access Token Sanctum di-store hashed.

## Incident (ringkas)
Kamera offline massal → cek `failed_jobs`, log, MediaMTX; bocor token CCTV → ganti token di DB + MediaMTX path; butuh emergency: disable publik dengan menonaktifkan HLS base kosong.
