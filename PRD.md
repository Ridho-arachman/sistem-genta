# PRD — GENTA Pangan Banten (Pengawasan Dapur MBG)

**Status**: aktif · **Terakhir diperbarui**: 2026-12-12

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
| `humas` | web-only, modul Berita | divisi Humas |
| `sdm` | web-only, modul Pegawai | divisi SDM |
| `organisasi` | web-only, modul Organisasi | divisi Organisasi |
| `mitra` | web-only, modul Dapur (terbatas dapur sendiri) | mitra eksternal |

Akses ke tiap modul ditentukan oleh **izin (permission)**, bukan sekadar role. Izin default per role tercantum di `ARCHITECTURE.md` dan di-seed lewat `PermissionSeeder`; admin mengatur izin per user via Manajemen Pengguna. Modul baru nanti tidak otomatis melekat ke admin — harus diberi izin secara eksplisit. Di atas izin modul ada dimensi **ruang (room)**: hak tiap user dicatat per kombinasi user × room × module × role (tabel `user_room_roles`), dan user bekerja dalam satu room aktif yang bisa diganti lewat switcher room. Detail matriks ada di `ARCHITECTURE.md` dan `SECURITY.md`.

## Fitur inti
1. Manajemen dapur (CRUD admin) + wilayah Banten (provinsi/kabupaten/kecamatan) + geofence (map_embed_url).
2. Manajemen CCTV: `rtsp_url` + `stream_key`, preview HLS, health check otomatis tiap menit (MediaMTX/HLS, ffprobe sebagai fallback), status online/offline/maintenance, alerta FCM saat transisi ke offline.
3. Laporan pengawasan harian (`laporans` + `laporan_hasil` + selfie disimpan sebagai file, kolom hanya berisi path).
4. Inspeksi (check-in/check-out + export).
5. Anomaly CCTV, FCM push notification, mobile API (Sanctum).
6. Dashboard pimpinan: ringkas (pimpinan, `kepala-dapur`), masih read-only sederhana.
7. **Portal modul (`/portal`)**: launcher kartu modul yang hanya menampilkan modul yang diizinkan akun; satu login, berpindah antar modul yang diizinkan tanpa login ulang (`redirect()->intended()`). Akses tiap modul difiatkan lewat izin (`module.users`, `module.dapur`, `module.cctv`, `module.cctv_anomalies`, `module.reports`, `module.settings`, `module.berita`, `module.pegawai`, `module.organisasi`), dikelola melalui Manajemen Pengguna. Admin pegang izin semua modul yang ada sekarang; modul baru nanti **tidak otomatis** diberikan ke admin.
8. **Modul Berita (divisi Humas)**: CRUD berita dengan status draft/published, slug unik, penulis.
9. **Modul Pegawai (divisi SDM)**: CRUD pegawai + relasi pegawai-dapur (pivot `pegawai_dapur`).
10. **Modul Organisasi (divisi Organisasi)**: CRUD Unit Organisasi + Program Pembinaan.
11. **Modul Dapur Mitra (divisi Mitra)**: CRUD dapur milik mitra sendiri + status verifikasi.
12. **Onboarding Akun Divisi**: Admin membuat akun divisi + kirim undangan email (link reset password, tanpa password plaintext); login pertama wajib ganti password (`must_change_password`); akun nonaktif (`is_active`) tidak bisa login dan sesi dicabut.
13. **Room-scoping (unit usaha/cabang/departemen)**: data dipisah per ruang (`rooms`; kolom `room_id` di tabel data; room aktif `users.active_room_id`); hak akses per ruang lewat matriks `user_room_roles` (user × room × module × role dengan peran `viewer`/`editor`/`admin_unit`/`superadmin`); pindah room via `POST /room/switch` (session-based, Opsi B). Portal menampilkan kartu ruang milik user; superadmin bisa lintas ruang dan setiap bypass dicatat di log.

## Non-goals
- **Rekaman video** tidak dipegang sistem ini. NVR hardware milik tim hardware.
- Tidak membangun Cloudflare One Client untuk produksi; server pusat **pull RTSP dari IP publik dapur lewat port-forward 554** (user menangani workaround ISP).
- Tidak ada fitur AI/LLM di rilis ini.
- Tidak ada multi-tenancy penuh (satu instance + satu database untuk semua unit/cabang, tanpa login/tenant terpisah) dan tidak ada billing. Sebagai gantinya, isolasi antar unit/cabang dilakukan lewat **room-scoping**: tabel `rooms` + `user_room_roles` + `users.active_room_id`, dengan data per ruang dipisah di tingkat query (bukan database terpisah).
- Tidak ada SSO eksternal (OAuth/SAML/Keycloak/Google/Microsoft). Sebagai gantinya, sistem pakai **single-login + portal modul + izin per modul** dalam satu domain Laravel: satu akun, satu login, satu sesi, dan akses ke tiap modul ditentukan oleh izin (permission), bukan hanya role. Akses dari platform masih dikunci (`restrict.platform`): `pengawas` & `kepala_dapur` hanya lewat aplikasi mobile Capacitor, `admin` & `pimpinan` hanya lewat web/desktop, `humas`/`sdm`/`organisasi`/`mitra` hanya lewat web/desktop.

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