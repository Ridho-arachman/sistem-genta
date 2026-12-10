# Aturan Arsitektur Room-Scoped Multi-Tenant — feature/sso

Aturan ini berlaku untuk seluruh implementasi fitur SSO + Module + Room (Unit/Cabang) Scoping di branch `feature/sso`. Tujuannya: memastikan isolasi data antar-room, konteks room aktif yang konsisten, dan fail-closed authorization.

## 1. Cabang & Git (Wajib)

- Selalu bekerja di branch `feature/sso`.
- **Jangan pernah** merge, rebase, atau commit langsung ke `master`/`main` sampai fitur SSO selesai dan disetujui.
- Setiap issue dikerjakan di branch sendiri yang dicabut dari `feature/sso`, lalu di-merge ke `feature/sso` setelah selesai dan lolos tes.
- Commit message harus menyebutkan nomor issue, contoh: `fixes #78: add rooms table + model + seeder`.

## 2. Database Schema (Tabel `rooms`)

- Tabel `rooms` harus dibuat dengan migration baru, nama file mengikuti pola `YYYY_MM_DD_HHMMSS_create_rooms_table.php`.
- Kolom wajib:
  - `id` ULID primary key, `keyType = string`, `incrementing = false`.
  - `kode` string unique (contoh: `unit-mbg`, `unit-pertanian`, `cabang-serang`).
  - `nama` string.
  - `tipe` enum (`unit_usaha`, `cabang`, `departemen`).
  - `parent_id` foreignUlid nullable ke `rooms.id` (hirarki, boleh null).
  - `is_active` boolean default true.
  - `created_by`, `updated_by`, `deleted_by` string nullable (audit trail, pola sama seperti model lain).
  - `softDeletes()` + `timestamps()`.
- Index: `kode` unique, `parent_id` index, `is_active` index.
- Jika menggunakan PostgreSQL, pastikan constraint `tipe` dan `kode` unique ditangani dengan benar.

## 3. Tabel Jembatan Akses 4D (`user_room_roles`)

- Migration baru, nama file mengikuti pola `*_create_user_room_roles_table.php`.
- Kolom:
  - `id` ULID primary key.
  - `user_id` foreignUlid ke `users.id`, onDelete cascade.
  - `room_id` foreignUlid ke `rooms.id`, onDelete cascade.
  - `module_id` string (kode modul, contoh: `humas`, `keuangan`, `gudang`, `dapur`, `laporan`).
  - `role` enum (`viewer`, `editor`, `admin_unit`, `superadmin`).
  - `is_active` boolean default true.
  - `created_at`, `updated_at`.
- Primary key / unique constraint pada kombinasi `user_id + room_id + module_id` (tidak boleh duplikat).
- Index: `user_id`, `room_id`, `module_id`, `is_active`.

## 4. Kolom `active_room_id` pada Tabel `users`

- Tambah kolom `active_room_id` foreignUlid nullable ke `rooms.id`, nullOnDelete.
- Index pada `active_room_id`.
- Default: saat login, jika `active_room_id` null, otomatis di-set ke room pertama yang dimiliki user (via `user_room_roles`).
- Jangan hapus atau overwrite data `active_room_id` yang sudah ada kecuali melalui method `setActiveRoom()`.

## 5. Model `Room` (`app/Models/Room.php`)

- Namespace `App\Models`.
- `use HasFactory, SoftDeletes`; `$keyType = 'string'`; `public $incrementing = false`.
- Fillable: `kode`, `nama`, `tipe`, `parent_id`, `is_active`, `created_by`, `updated_by`, `deleted_by`.
- Casts: `deleted_at` datetime, `is_active` boolean, `parent_id` string, `created_by`/`updated_by`/`deleted_by` string.
- `booted()`: `creating` set ULID jika kosong; `deleting` set `deleted_by` jika soft delete dan `auth()->check()`.
- Relasi:
  - `parent()`: `belongsTo(Room::class, 'parent_id')`.
  - `children()`: `hasMany(Room::class, 'parent_id')`.
  - `users()`: `belongsToMany(User::class, 'user_room_roles')` dengan pivot `room_id`, `user_id`, `module_id`, `role`, `is_active`.
- Method wajib:
  - `isActive(): bool` — kembalikan `is_active`.
  - `getFullPath(): ?string` — path hirarki (contoh: `Unit MBG > Cabang Serang`), gabungkan nama dari root sampai node ini.
  - `scopeActive(query)`: `where('is_active', true)`.
  - `scopeByKode(query, string $kode)`: `where('kode', $kode)`.

## 6. Model `User` — Method Room Context

Tambahkan ke `app/Models/User.php` (jangan ubah method yang sudah ada, hanya tambah):

- Fillable tambahan: `active_room_id`.
- Casts tambahan: `active_room_id` string.
- Relasi:
  - `activeRoom()`: `belongsTo(Room::class, 'active_room_id')`.
  - `roomRoles()`: `belongsToMany(Room::class, 'user_room_roles')->withPivot('module_id', 'role', 'is_active')` atau relasi ke model pivot terpisah jika perlu.
- Method wajib:
  - `setActiveRoom(string|int $roomId): bool` — cek `hasAccessToRoom($roomId)`, jika iya set `active_room_id` dan save, kembalikan true; jika tidak kembalikan false.
  - `hasAccessToRoom(string $roomId): bool` — cek ada baris `user_room_roles` aktif untuk user + room tersebut.
  - `availableRooms(): Collection` — daftar room yang boleh diakses user (dengan `is_active = true`).
  - `availableRoomsWithModules(): Collection` — daftar room beserta module + role yang dimiliki di tiap room.
  - `canInRoom(string $module, string $role, ?string $roomId = null): bool` — cek izin user pada module + role di room tertentu (default pakai `active_room_id`).
  - `getActiveRoomAttribute()` — accessor mengembalikan model `Room` atau null.

## 7. Global Scope `RoomScope` pada Semua Model Data

- Buat trait atau class `App\Scopes\RoomScope` (sesuai konvensi proyek).
- Saat `auth()->check()` dan user bukan superadmin, otomatis tambahkan `where('room_id', auth()->user()->active_room_id)` ke setiap query pada model yang punya kolom `room_id`.
- Superadmin boleh bypass scope (lihat aturan #10).
- Setiap model data baru (berita, pegawai, dapur, unit organisasi, laporan, cctv, dll.) yang menyimpan data per-room harus menambahkan kolom `room_id` foreignUlid nullable ke `rooms.id`, index, dan apply `RoomScope`.
- Model yang sudah ada dan menyimpan data per-room: tambah `room_id` via migration terpisah (issue #88).

## 8. Middleware `EnsureRoomContext`

- Buat `app/Http/Middleware/EnsureRoomContext.php`.
- Daftarkan di `app/Http/Kernel.php` (atau bootstrap middleware sesuai versi Laravel).
- Fungsi middleware per request:
  1. Jika `auth()->check()`:
     - Jika `active_room_id` null: set ke room pertama yang dimiliki user; jika user tidak punya room sama sekali → redirect/abort 403.
     - Jika `active_room_id` tidak valid atau user tidak punya akses: reset ke room pertama yang valid, atau abort 403.
  2. Simpan `active_room_id` ke session untuk konsistensi.
- Middleware ini wajib diletakan setelah middleware autentikasi (auth/web).

## 9. Context Switching (Ganti Room Aktif)

- Endpoint: `POST /room/switch/{roomId}` atau `POST /active-room/switch` (keputusan route ada di issue #86).
- Controller memvalidasi:
  1. User login.
  2. Room tujuan ada dan aktif (`is_active = true`).
  3. User punya akses ke room tujuan (`user_room_roles` aktif).
  4. Set `active_room_id` = room tujuan, simpan ke session + database.
- Kembalikan response JSON atau redirect dengan flash message sukses.
- Gagal → 403 dengan pesan "Anda tidak memiliki akses ke ruangan tersebut".

## 10. Superadmin & Fail-Closed Authorization

- `superadmin` (role pada `user_room_roles`) boleh mengakses semua room tanpa pembatasan `room_id`, TAPI tetap perlu memilih `active_room_id` untuk konteks tampilan. Semua aksi superadmin harus dicatat audit log.
- **Fail-closed:** Defaultnya ditolak (403) jika tidak ada baris `user_room_roles` yang cocok untuk `user + room + module + role`. Tidak ada implicit allow.
- Policy wajib cek kombinasi `user + role + module + room`, bukan hanya `user + role`.

## 11. Policy Room-Scoped (`app/Policies/*.php`)

- Setiap policy untuk model data yang punya `room_id` harus:
  - `viewAny`: cek `room_id` match dengan `active_room_id` (atau bypass superadmin).
  - `view`: cek `model->room_id === active_room_id` dan user punya role viewer+ di module terkait.
  - `create`, `update`, `delete`: cek `room_id` match + role editor/admin_unit/superadmin di module terkait.
- Method helper: `canInRoom($user, $module, $role, $roomId)`.
- Jika tidak ada baris `user_room_roles` yang cocok → 403 (fail-closed).

## 12. Struktur Route (Keputusan Menunggu Issue #86)

- **Rekomendasi MVP:** Session-based. URL tetap `/humas/berita`, `/keuangan/laporan`, dll. Room aktif diambil dari session/`active_room_id`.
- Alternatif: URL prefix `/room/{room}/humas/berita` (untuk deep-linking per room, fase lanjutan).
- Jangan membuat keduanya secara bersamaan sebelum issue #86 disetujui.
- Route switch room harus dilindungi oleh middleware auth + EnsureRoomContext.

## 13. UI: Room Switcher + Badge Room Aktif

- Header harus menampilkan room aktif (contoh: `🏢 Unit: MBG`) dengan dropdown switcher.
- Dropdown menampilkan semua `availableRooms()` user.
- Badge room aktif ditampilkan di semua halaman (atau setidaknya halaman utama/dashboard/portal).
- Saat user switch room, halaman harus reload/refresh dengan konteks room baru.
- Tidak boleh menampilkan room yang tidak dimiliki user di dropdown.

## 14. Portal: Kartu Ruang (Bukan Hanya Modul)

- Portal harus menampilkan kartu ruang (rooms) yang dimiliki user, bukan hanya flat list kartu modul.
- Setiap kartu ruang menunjukkan daftar modul yang dapat diakses user di room tersebut.
- Stats di kartu ruang harus difilter berdasarkan `active_room_id`.

## 15. Seeder

- `RoomSeeder`: buat room default `unit-mbg` (Unit MBG Banten), tipe `unit_usaha`, `is_active = true`. Opsional: `unit-pertanian`, `unit-peternakan`, `cabang-serang`, `cabang-pandeglang` dengan `is_active = false` (diaktifkan nanti).
- `UserSeeder`: setelah membuat user, set `active_room_id` = `unit-mbg` untuk semua user existing. Buat baris `user_room_roles` untuk setiap user ke room `unit-mbg` dengan role sesuai divisi mereka.
- Seeder harus idempotent (bisa dijalankan berkali-kali tanpa duplikasi).

## 16. Migrasi Data Existing (Issue #88)

- Migration tambah `room_id` ke semua tabel data yang perlu: `beritas`, `pegawais`, `dapurs`, `unit_organisasi`, `laporans`, `cctvs`, dll.
- Kolom `room_id` nullable dulu, kemudian diisi dengan `unit-mbg` untuk semua baris existing.
- Setelah diisi, ubah menjadi not nullable (atau biarkan nullable dengan catatan).
- User existing: set `active_room_id` = `unit-mbg`.
- Tidak boleh ada data yang hilang selama migrasi.

## 17. Tes (Issue #89)

- `RoomIsolationTest`: user room A tidak bisa lihat/edit data room B (403 atau data kosong).
- `RoomSwitchTest`: switch room berhasil dan data berubah konteks sesuai room baru.
- `RoomAccessTest`: user tanpa akses ke room → 403.
- `MultiRoomUserTest`: satu user dengan role berbeda di 2 room berbeda.
- Semua tes harus hijau, tidak ada data bocor antar room.
- Fail-closed: defaultnya ditolak jika tidak ada izin eksplisit.

## 18. Dokumentasi (Issue #90)

Sinkronkan semua root docs dengan arsitektur room-scoped baru:
- `PRD.md`: tambah tabel role × module × room, non-goal multi-tenancy diubah (sudah ada room-scoped).
- `ARCHITECTURE.md`: diagram 3D permission matrix, room scope flow.
- `APP_FLOW.md`: flow switch room, flow akses data per room.
- `DATABASE.md`: skema `rooms`, `user_room_roles`, `active_room_id`.
- `SECURITY.md`: matriks role × module × room, fail-closed per room.
- Tidak boleh ada kontradiksi antara dokumen dan kode.

## 19. Pint & Code Style

- Setelah modifikasi file PHP, jalankan `vendor/bin/pint --dirty --format agent` sebelum commit.
- Ikuti PSR-12, type hint semua method parameter, explicit return type, gunakan PHPDoc blocks.
- ULID untuk ID primary (pola yang sudah ada di proyek).
- Nama variabel dan method dalam Bahasa Inggris deskriptif (contoh: `isActiveAccount`, `setActiveRoom`, `canInRoom`).

## 20. Testing & CI

- Jalankan `vendor/bin/pest --filter=testName` atau `php artisan test --compact` setelah setiap perubahan.
- Full test suite harus hijau sebelum merge ke `feature/sso`.
- CI: Pint + full suite (GitHub Actions).

---

**Ringkasan singkat untuk AI saat mengerjakan setiap issue:**

1. Baca aturan di file ini sebelum mulai coding.
2. Ikuti pola kode yang sudah ada di proyek (ULID, SoftDeletes, audit trail `created_by`/`updated_by`/`deleted_by`, `booted()`).
3. Jangan sentuh `master`/`main`.
4. Setelah selesai, jalankan Pint + tes terkait.
5. Commit dengan message yang menyebutkan nomor issue.
