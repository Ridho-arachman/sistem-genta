# APP_FLOW — Alur aplikasi

**Status**: aktif · 2026-11-23

## 1. Login & hak akses
1. `GET /login` → form. `POST /login` dibatasi limiter `auth`: 5/menit per IP dan 30/menit per email (429). Untuk yang sudah login: 5/menit per user.
2. Setelah sukses, redirect `/dashboard` yang memilih halaman berdasarkan `role`:
   - admin → `admin.dashboard`; manajerial → `manajerial.dashboard`; kepala_dapur → `kepala-dapur.dashboard` (hanya app); pengawas → `pengawas.dashboard` (hanya app). Akses platform dibatasi oleh `restrict.platform`: `pengawas` & `kepala_dapur` hanya lewat aplikasi mobile Capacitor, `admin` & `manajerial` hanya lewat web/desktop.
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

## 7. Alur error utama
- Validasi gagal → redirect back + `withErrors` → `<x-toast />` (alert daisyUI kanan-bawah).
- 403 (peran tidak sesuai) → halaman 403/redirect login.
- 429 (rate limit) → halaman 429, dengan header `Retry-After`. Terjadi pada endpoint kredensial dan API mobile saat melebihi batas.
- Kamera offline → status per kamera di UI + notifikasi FCM admin.
- Mobile: error ditampilkan inline (lihat `ERROR_STATES.md`).

## 8. Yang TIDAK ada (jangan diharapkan di kode)
- Tidak ada route `/register`.
- Tidak ada `routes/api.php`, tidak ada WebSocket/reverb/broadcast.
- Tidak ada remember-me token rotation khusus (bawaan Laravel).
- Tidak ada fitur AI/LLM.
