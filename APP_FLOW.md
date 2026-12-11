# APP_FLOW — Alur aplikasi

**Status**: aktif · 2026-12-12

## 1. Login & hak akses
1. `GET /login` → form. `POST /login` dibatasi limiter `auth`: 5/menit per IP dan 30/menit per email (429). Untuk yang sudah login: 5/menit per user.
2. Setelah sukses, redirect `/dashboard`:
   - admin & pimpinan (web) → `portal` (launcher modul, pintu tunggal).
   - kepala_dapur & pengawas (mobile/Capacitor) → dashboard per peran (`kepala-dapur.dashboard` / `pengawas.dashboard`).
   - humas & sdm & organisasi & mitra (web) → `portal` (launcher modul).
   Akses platform dibatasi oleh `restrict.platform`: `pengawas` & `kepala_dapur` hanya lewat aplikasi mobile Capacitor, `admin` & `pimpinan` & `humas` & `sdm` & `organisasi` & `mitra` hanya lewat web/desktop.
2.1. `GET /portal` (wajib login + `restrict.platform`): menampilkan hanya kartu modul yang diizinkan akun (`Gate::allows('module.*')`). Klik kartu → belum login diarahkan ke `/login` lalu `redirect()->intended()` ke modul tujuan; sudah login tapi tidak punya izin → 403. Berpindah antar modul yang diizinkan tidak perlu login ulang (satu sesi).
2.2. Saat login, user tanpa `active_room_id` otomatis diarahkan ke room pertama yang bisa diaksesnya (`AuthController`); kalau tidak punya room sama sekali, middleware `room.context` mengarahkan ke `GET /room/select` (lihat bagian 12).
3. Soft-deleted (`deleted_at`) ditolak dengan pesan "Akun dinonaktifkan".
4. Logout `POST /logout` → kembali ke landing.

## 2. Admin: kelola dapur
`admin/dapurs` (index/create/edit) → pilih wilayah Banten (dropdown kabupaten → kecamatan, `config/banten.php`) → simpan. Pengawas bisa ditugaskan lewat pivot `dapur_user`.

## 3. Admin: kelola CCTV
1. `admin/cctvs/create` → `dapur_id`, `nama`, `rtsp_url`, `section`, `camera_number`.
2. Saat store/update, `syncStreamPath()` mendaftarkan path ke MediaMTX (jika `CCTV_MEDIAMTX_API` terkonfigurasi).
3. Preview di halaman Monitoring CCTV dan detail kamera: WebRTC/WHEP dulu (`config('cctv.webrtc_base') . '/' . $stream_key . '/whep'`), fallback HLS (`config('cctv.hls_base') . '/' . $stream_key . '/index.m3u8'`; keduanya bisa kosong bila env-nya tidak di-set).
4. Health check (`cctv:health-check` tiap menit) memprobe tiap dapur (≤ 5 kamera × 8 detik), menulis `status` + `last_checked_at`, dan mengirim FCM hanya pada transisi ke offline.

## 4. Laporan pengawasan (semua peran, via mobile/web)
`pengawas/laporan` atau `admin/laporan` — list + detail + export. Isi: `laporan_hasil` per indikator, `selfie_photo` (path di disk privat; data URL lama ditoleransi), `latitude/longitude/address` (foto tidak menyimpan lat/long sendiri setelah migrasi Drop). Inspeksi check-in/out + export tersedia di `admin/inspeksi` dan `pengawas/inspeksi`.

## 5. Anomali CCTV
`admin/cctv-anomalies` (create/list/show).

## 6. API mobile (`/api/mobile`, Sanctum)
- `POST /fcm-token` — simpan token FCM device.
- `POST /absensi/auto-checkin` — check-in via geofence (sekarang membuat `Laporan`). Dibatasi 30/menit per user (limiter `mobile`).

## 7. Modul Berita (divisi Humas)
`humas/berita` (index/create/show/edit) → CRUD berita dengan `judul`, `slug` unik, `ringkasan`, `isi`, `gambar`, `status` (draft/published), `published_at`. `author_id` merujuk ke user pembuat. Policy: `humas` & `admin` kelola; `published` bisa dilihat publik.

## 8. Modul Pegawai (divisi SDM)
`sdm/pegawai` (index/create/show/edit) → CRUD pegawai dengan `nama`, `nip`, `email`, `jabatan`, `divisi`, `unit_organisasi_id`, `status`. Relasi pivot `pegawai_dapur` untuk assignment pegawai ke dapur. Policy: `sdm` & `admin` & `pimpinan` baca; `sdm` & `admin` kelola.

## 9. Modul Organisasi (divisi Organisasi)
`organisasi/unit` (index/create/show/edit) → CRUD Unit Organisasi + Program Pembinaan. Policy: `organisasi` & `admin` & `pimpinan` baca; `organisasi` & `admin` kelola.

## 10. Modul Dapur Mitra (divisi Mitra)
`mitra/dapurs` (index/create/show/edit) → CRUD dapur milik mitra sendiri (`mitra_id` = user login). `status_verifikasi` untuk alur verifikasi admin. Policy: `mitra` hanya dapur milik sendiri; `admin` & `pimpinan` semua.

## 11. Onboarding Akun Divisi
Admin membuat user divisi via `admin/users/create`:
- Pilih role divisi (`humas`/`sdm`/`organisasi`/`mitra`).
- Field `is_active` (default aktif; nonaktif = tidak bisa login).
- Jika password kosong → `must_change_password = true` → kirim email undangan (link reset password via Laravel password broker, **tanpa password plaintext**).
- Login pertama akun dengan `must_change_password` → diarahkan ke `/password/change` (wajib ganti password baru, tidak bisa lanjut sebelum selesai).
- Akun nonaktif (`is_active = false`) → tidak bisa login, sesi lama dicabut (soft delete tidak digunakan untuk ini; `is_active` boolean di `users`).

## 12. Pilih & ganti ruang (room)
1. **Pilih room pertama**: user belum punya `active_room_id` (dan bukan role admin) dilempar middleware `room.context` (`EnsureRoomContext`) ke `GET /room/select` — halaman kartu ruang milik user (`availableRooms()`: baris `user_room_roles` aktif + room aktif). Role admin (superadmin) tidak dipaksa, boleh lintas room tanpa room aktif.
2. **Ganti room**: `POST /room/switch` (`RoomController@switch`, body `room_id`) hanya menerima room milik user — kalau tidak, 403 "Anda tidak memiliki akses ke ruangan tersebut."; sukses → `active_room_id` disimpan (kolom `users` + session) dan user kembali ke halaman asal atau `/portal` dengan status "Ruangan aktif berhasil diubah.". Pengalih room ada di header `x-portal-header`; portal menampilkan kartu ruang + modul + statistik per room.
3. **Struktur URL**: session-based (Opsi B, keputusan #86) — URL modul tidak memuat room (`/humas/berita`); room aktif dibaca dari session/`active_room_id`.
4. **Akses data per room**: setiap query model ber-`HasRoomScope` (Berita, Pegawai, Dapur, UnitOrganisasi, Laporan, Cctv, CctvAnomalyReport, ProgramPembinaan, PegawaiDapur) difilter `RoomScope` ke `room_id = active_room_id`; user belum memilih room → 0 baris (fail-closed). Aksi tulis/baca lewat policy `canInRoom()` (user × module × room × role) — tanpa baris `user_room_roles` yang cocok → 403. Superadmin (role `admin` atau baris `user_room_roles` role `superadmin`) lintas room, setiap bypass dicatat `Log::info`.
5. **Room-scoped penuh (isu #103)**: `laporan` & `cctv-anomaly` kini room-scoped di level policy (`LaporanPolicy` & `CctvAnomalyReportPolicy` memakai `AuthorizesRoom`), di atas lapis `RoomScope` yang tetap mengisolasi — membuka detail room lain → 404, tidak bocor.

## 13. Alur error utama
- Validasi gagal → redirect back + `withErrors` → `<x-toast />` (alert daisyUI kanan-bawah).
- 403 (peran tidak sesuai) → halaman 403/redirect login.
- 429 (rate limit) → halaman 429, dengan header `Retry-After`. Terjadi pada endpoint kredensial dan API mobile saat melebihi batas.
- Kamera offline → status per kamera di UI + notifikasi FCM admin.
- Mobile: error ditampilkan inline.

### 13.1 Tabel status error

| Kelas | Trigger | Respons | Di mana |
|---|---|---|---|
| Login gagal | kredensial salah | redirect back + `errors` (email) | `AuthController@login` |
| Akun nonaktif | `deleted_at` atau `is_active=false` | `Email atau password salah` (pesan generik) | `AuthController@login`, `sendResetLink`, `reset` |
| 429 | melebihi batas rate limit | halaman 429 + header `Retry-After` | limiter `auth` / `mobile` / `web` |
| 403 | peran tidak sesuai | halaman 403 | middleware |
| 403 | room bukan milik user | halaman 403 | `ValidateRoomAccess` (`room.access`), `RoomController@switch` |
| Validasi form | `validate()` gagal | kembali ke form + `withErrors` + `withInput` | semua controller |
| CCTV tidak reachable | MediaMTX/HLS tidak menjawab | status `offline`, `last_checked_at` terisi, FCM saat transisi | `CctvHealthCheckJob` |
| MediaMTX down | API `:9997` mati | `syncStreamPath` log warning, publish jalan terus | `MediaMtxClient` |
| Mobile 401 | token Sanctum invalid | aplikasi mobile → login ulang | `auth:sanctum` |
| Mobile 422 | validasi gagal | error per field | controller |
| View hilang | route menunjuk view tidak ada | 500 `View [x] not found` | dideteksi di test |
| Queue gagal | job error | `failed_jobs`, coba ulang (tries=3, backoff) | `CctvHealthCheckJob` |

**Pola validasi inline**
- Blade: `@error('field') ... @enderror` atau `old('field')` untuk isi ulang.
- 422 JSON untuk mobile: `{ "message": "...", "errors": { "field": ["..."] } }` (default Laravel).

**Cek manual**
- `php artisan cctv:health-check` → lihat `last_checked_at` terisi & job gagal di `failed_jobs`.
- `storage/logs/laravel.log` (mode debug) untuk stack 500 — **jangan tayang di produksi (`APP_DEBUG=false`)**.

**Belum ada**
- Halaman error custom (404/500) belum dibuat — error umum memakai default Laravel.
- Tidak ada alert lintas halaman (mis. notif banner "sistem dalam pemeliharaan") selain toast inline.

## 14. Yang TIDAK ada (jangan diharapkan di kode)
- Tidak ada route `/register`.
- Tidak ada `routes/api.php`, tidak ada WebSocket/reverb/broadcast.
- Tidak ada remember-me token rotation khusus (bawaan Laravel).
- Tidak ada fitur AI/LLM.