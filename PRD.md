# PRD — GENTA Pangan Banten (Pengawasan Dapur MBG)

**Status**: aktif · **Terakhir diperbarui**: 2026-11-23

## Ringkasan
Aplikasi web + mobile untuk pengawasan operasional dapur Pangan Banten (Program MBG).
~**400 dapur**, @ 3–5 kamera CCTV (**±1.600 kamera**), 1 pengawas untuk tiap **5 dapur**,
pimpinan (pimpinan) melihat dashboard read-only.

## Pengguna & peran
| Peran | Akses | Catatan |
|---|---|---|
| `admin` | pengaturan + manajemen pengguna (users, pengaturan) + semua modul yang ada sekarang | 1–beberapa orang |
| `pimpinan` | read-only (dashboard, dapur, CCTV, anomaly, inspeksi, ekspor) | pimpinan |
| `pengawas` | mobile app-only (web diblokir), inspeksi, laporan | 1 per 5 dapur |
| `kepala_dapur` | mobile app-only (web diblokir), read-only dashboard/dapur/CCTV | per dapur |

Akses ke tiap modul ditentukan oleh **izin (permission)**, bukan sekadar role. Izin default per role tercantum di `ARCHITECTURE.md` dan di-seed lewat `PermissionSeeder`; admin mengatur izin per user via Manajemen Pengguna. Modul baru nanti tidak otomatis melekat ke admin — harus diberi izin secara eksplisit.

## Fitur inti
1. Manajemen dapur (CRUD admin) + wilayah Banten (provinsi/kabupaten/kecamatan) + geofence (map_embed_url).
2. Manajemen CCTV: `rtsp_url` + `stream_key`, preview HLS, health check otomatis tiap menit (MediaMTX/HLS, ffprobe sebagai fallback), status online/offline/maintenance, alerta FCM saat transisi ke offline.
3. Laporan pengawasan harian (`laporans` + `laporan_hasil` + selfie disimpan sebagai file, kolom hanya berisi path).
4. Inspeksi (check-in/check-out + export).
5. Anomaly CCTV, FCM push notification, mobile API (Sanctum).
6. Dashboard pimpinan: ringkas (pimpinan, `kepala-dapur`), masih read-only sederhana.
7. Portal modul (`/portal`): launcher kartu modul yang hanya menampilkan modul yang diizinkan akun; satu login, berpindah antar modul yang diizinkan tanpa login ulang (`redirect()->intended()`). Akses tiap modul difiatkan lewat izin (`module.users`, `module.dapur`, `module.cctv`, `module.cctv_anomalies`, `module.reports`, `module.settings`), dikelola melalui Manajemen Pengguna. Admin pegang izin semua modul yang ada sekarang; modul baru nanti **tidak otomatis** diberikan ke admin.

## Non-goals
- **Rekaman video** tidak dipegang sistem ini. NVR hardware milik tim hardware.
- Tidak membangun Cloudflare One Client untuk produksi; server pusat **pull RTSP dari IP publik dapur lewat port-forward 554** (user menangani workaround ISP).
- Tidak ada fitur AI/LLM di rilis ini.
- Tidak ada multi-tenancy di luar peran di atas; tidak ada billing.
- Tidak ada SSO eksternal (OAuth/SAML/Keycloak/Google/Microsoft). Sebagai gantinya, sistem pakai **single-login + portal modul + izin per modul** dalam satu domain Laravel: satu akun, satu login, satu sesi, dan akses ke tiap modul ditentukan oleh izin (permission), bukan hanya role. Akses dari platform masih dikunci (`restrict.platform`): `pengawas` & `kepala_dapur` hanya lewat aplikasi mobile Capacitor, `admin` & `pimpinan` hanya lewat web/desktop.

## Skala & SLA (target)
- 400 job health-check/menit; tiap job probe ≤ 5 kamera × 8 detik.
- Praktis: `docker compose up -d --scale queue=10` di server produksi, atau longgarkan jadwal health check bila worker terbatas.
- Waktu kerja pengawas: web pakai aplikasi mobile (Capacitor), foto disimpan sebagai file (path di DB), geofence dihitung di perangkat mobile.

## Definisi selesai (rilis ini)
- Full test suite hijau (angka tes mengikuti keluaran `vendor/bin/pest`).
- CI GitHub Actions (Pint + full suite).
- Doc suite (root) lengkap dan sinkron dengan kode.

## Risiko terbuka
Lihat `TASKS.md`. Yang paling penting: belum ada TLS/domain produksi, belum ada monitoring produksi, dashboard pimpinan masih stub, dan 4 view pengawas (`pengawas.cctvs.*`) yang diminta dulu belum ada karena memang tidak ada route-nya.
