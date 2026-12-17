# APP_FLOW — Alur aplikasi

**Status**: aktif · 2026-11-23

## 1. Login & hak akses
1. `GET /login` → form. `POST /login` dibatasi limiter `auth`: 5/menit per IP dan 30/menit per email (429). Untuk yang sudah login: 5/menit per user.
2. Setelah sukses, redirect `/dashboard` yang memilih halaman berdasarkan `role`:
   - admin → `admin.dashboard`; pimpinan → `pimpinan.dashboard`; kepala_dapur → `kepala-dapur.dashboard` (hanya app); pengawas → `pengawas.dashboard` (hanya app). Akses platform dibatasi oleh `restrict.platform`: `pengawas` & `kepala_dapur` hanya lewat aplikasi mobile Capacitor, `admin` & `pimpinan` hanya lewat web/desktop.
3. Soft-deleted (`deleted_at`) ditolak dengan pesan "Akun dinonaktifkan".
4. Logout `POST /logout` → kembali ke landing.

## 2. Admin: kelola dapur
`admin/dapurs` (index/create/edit) → pilih wilayah Banten (dropdown kabupaten → kecamatan, `config/banten.php`) → simpan. Pengawas bisa ditugaskan lewat pivot `dapur_user`.

## 3. Admin: kelola CCTV
1. `admin/cctvs/create` → `dapur_id`, `nama`, `rtsp_url`, `section`, `camera_number`.
2. Saat store/update, `syncStreamPath()` mendaftarkan path ke MediaMTX (jika `CCTV_MEDIAMTX_API` terkonfigurasi).
3. Preview di halaman Monitoring CCTV dan detail kamera: WebRTC/WHEP dulu (`config('cctv.webrtc_base') . '/' . $stream_key . '/whep'`), fallback HLS (`config('cctv.hls_base') . '/' . $stream_key . '/index.m3u8'`; keduanya bisa kosong bila env-nya tidak di-set).
4. Rekonsiliasi (`cctv:reconcile` tiap 2 menit, konfigurabel via `CCTV_RECONCILE_EVERY_MINUTES`) membaca `/v3/paths/list` berpaginasi (liveness dari `available`), mendaftarkan ulang path yang hilang (tahan restart MediaMTX), memprobe kamera ambigu via playlist HLS (ffprobe last-resort), dan menerapkan state machine flapping (3 kegagalan berurutan → `offline`; webhook `runOnAvailable`/`runOnUnavailable` jadi sinyal real-time). FCM hanya pada transisi, dengan cooldown per kamera.

## 4. Laporan pengawasan (semua peran, via mobile/web)
`pengawas/laporan` atau `admin/laporan` — list + detail + export. Isi: `laporan_hasil` per indikator, `selfie_photo` (path di disk privat; data URL lama ditoleransi), `latitude/longitude/address` (foto tidak menyimpan lat/long sendiri setelah migrasi Drop). Inspeksi check-in/out + export tersedia di `admin/inspeksi` dan `pengawas/inspeksi`.

## 5. Anomali CCTV
`admin/cctv-anomalies` (create/list/show).

## 6. API mobile (`/api/mobile`, Sanctum)
- `POST /fcm-token` — simpan token FCM device.
- `POST /absensi/auto-checkin` — check-in via geofence (sekarang membuat `Laporan`). Dibatasi 30/menit per user (limiter `mobile`).

## 7. Alur error utama
- Validasi gagal → redirect back + `withErrors` → `<x-toast />` (alert daisyUI kanan-bawah).
- 403 (peran tidak sesuai) → halaman 403/redirect login.
- 429 (rate limit) → halaman 429, dengan header `Retry-After`. Terjadi pada endpoint kredensial dan API mobile saat melebihi batas.
- Kamera offline → status per kamera di UI + notifikasi FCM admin.
- Mobile: error ditampilkan inline (lihat bagian "ERROR_STATES — Status error" di dokumen ini).

## 8. Yang TIDAK ada (jangan diharapkan di kode)
- Tidak ada route `/register`.
- Tidak ada `routes/api.php`, tidak ada WebSocket/reverb/broadcast.
- Tidak ada remember-me token rotation khusus (bawaan Laravel).
- Tidak ada fitur AI/LLM.

---

## ERROR_STATES — Status error & cara ditampilkan

**Status**: aktif · 2026-11-23

### Filosofi
Jangan ubah perilaku error tanpa alasan. Pesan generik di login (`Email atau password salah`) menjaga keamanan (tidak membocorkan apakah email terdaftar). Notifikasi memakai `<x-toast />` (alert daisyUI di kanan-bawah, `alert-success`/`alert-error`).

### Tabel error

| Kelas | Trigger | Respons | Di mana |
|---|---|---|---|
| Login gagal | kredensial salah | redirect back + `errors` (email) | `AuthController@login` |
| Akun nonaktif | `deleted_at` terisi | `Email atau password salah` (pesan generik) | `AuthController@login`, `sendResetLink`, `reset` |
| 429 | melebihi batas rate limit (5/menit IP atau email di endpoint kredensial; 30/menit user mobile; 60/menit user per rute web) | halaman 429 + header `Retry-After` | limiter `auth` / `mobile` / `web` |
| 403 | peran tidak sesuai (`role:`, `canAccessDapur`) | halaman 403 | middleware |
| Validasi form | `validate()` gagal | kembali ke form + `withErrors` + `withInput` | semua controller |
| CCTV tidak reachable | MediaMTX/HLS tidak menjawab (fallback `ffprobe`) | status `offline` setelah 3 strike berurutan, `last_checked_at` terisi, FCM saat transisi | `CctvReconcile` + `CctvProbeJob` + `CctvStatusService` |
| MediaMTX down | API `:9997` mati | `syncStreamPath` log warning, publish jalan terus | `MediaMtxClient` |
| Mobile 401 | token Sanctum invalid | aplikasi mobile → login ulang | `auth:sanctum` |
| Mobile 422 | validasi gagal | error per field | controller |
| View hilang | route menunjuk view tidak ada (pernah terjadi) | 500 `View [x] not found` | dideteksi di test (case lama sudah diperbaiki) |
| Queue gagal | job error | `failed_jobs`, coba ulang (tries/backoff per job) | `CctvProbeJob` |

### UI pattern validasi inline
- Blade: `@error('email') <p class="text-error text-sm mt-1">{{ $message }}</p> @enderror` atau `old('email')` untuk isi ulang.
- 422 JSON untuk mobile: `{ "message": "...", "errors": { "field": ["..."] } }` (default Laravel).

### Cek manual
- `php artisan cctv:reconcile` → lihat ringkasan siklus (kamera, available, re-registered, probe) & `last_checked_at` terisi & job gagal (kalau ada) di `failed_jobs`.
- `storage/logs/laravel.log` (mode debug) untuk stack 500 — **jangan tayang di produksi (`APP_DEBUG=false`)**.

### Belum ada
- Halaman error custom (404/500) belum dibuat — error umum memakai default Laravel.
- Tidak ada alert lintas halaman (mis. notif banner "sistem dalam pemeliharaan") selain toast inline.
