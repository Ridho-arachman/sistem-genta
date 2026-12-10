# TASKS — Backlog & status

**Status**: aktif · 2026-11-23 · bekerja paling baik bersama `CHANGELOG.md`

## Selesai (2026-11-24)
- [x] Sisa backlog kecil: password rule disatukan ke `Password::defaults()` (`reset` + `updatePassword`), policy SP (`SpWarningPolicy`) + `authorize` di `SpWarningController`, trait `AuthorizesRequests` dipindah ke `Controller` dasar (4 controller tak perlu ulang), `SANCTUM_*` masuk `.env.example`, pesan validasi mati di `storeUser` dibuang
- [x] Audit N+1 diformalkan jadi tes: `NoLazyLoadingTest` (17 halaman dengan `preventLazyLoading`) — hijau, jadi tak ada perbaikan N+1 baru
- [x] Komponen Blade pengawas vs admin sengaja tidak digabung (props/kelas berbeda; lihat CHANGELOG)

## Selesai (2026-11-23)
- [x] Audit konsistensi repo: upload foto (ekstensi dari allowlist), ekspor XLSX berskope pengawas, API mobile check-in hanya dapur assignment, dashboard status dapur (progress/status dari accessor `Dapur`), restore user mempertahankan pivot, statistik tak menghitung user terhapus, SP hanya untuk pengawas, teks `switch-mode.bat` yang tidak ada di `public/index.html` — plus 12 tes regresi
- [x] Link/aksi role read-only di view admin (`cctv-anomalies`, `cctvs`, `dapurs`, `inspeksi`) dibetulkan agar tidak kena 403, plus tes `RoleReadOnlyPageTest` (8 tes)
- [x] Data Dapur read-only: halaman index 500 (`$filterOptions` hanya admin) + daftar kosong (`$dapurData` hanya admin) diperbaiki
- [x] Dokumen disinkronkan dengan kode: policy/service yang dihapus, `selfie_photo` sebagai path, angka suite, jadwal health check "tiap menit"

## Selesai (2026-11-18, lanjutan)
- [x] Sidebar `admin/layouts/app.blade.php` role-aware (pimpinan/kepala-dapur punya menu lengkap; sebelumnya ngarah ke halaman 403)
- [x] Hapus dead-code `FcmService::sendAbsensiReminder()` (Absensi sudah dihapus sejak 2026-11-02)

## Selesai (2026-11-18)
- [x] Hapus kolom `ip_address`/`hls_url`; `stream_url` murni HLS (`CCTV_HLS_BASE + stream_key`)
- [x] Fix `jobs`/`failed_jobs` PK; `retry_after` 300; `CctvHealthCheckJob` tries/backoff
- [x] Rate limit login & forgot-password (5/menit)
- [x] Indeks `laporans` & `dapur_user(user_id)`
- [x] CI penuh Hijau (48 tes) + Pint
- [x] Hapus dead code Absensi; 4 view role read-only dibuat
- [x] Dockerize app/queue/scheduler/MediaMTX (config valid; **image belum ke-build**, Docker Desktop mati)

## Untuk rilis produksi (Tier 1 — butuh server/domain)
- [ ] Nginx + TLS (Let's Encrypt) + domain; hapus `APP_DEBUG=true`
- [ ] HSTS + security headers (X-Content-Type-Options, Referrer-Policy, CSP sesuai kebutuhan HLS/leaflet)
- [ ] Port-forward 554 per dapur (±400) — pekerjaan ISP/lapangan; verifikasi 1 dapur dulu
- [ ] `pg_dump` terjadwal (cron/sistemd timer pakai `scripts/backup-db.sh`)
- [ ] Monitoring: queue depth, worker mati, ffprobe timeout rate; alert ke masalah admin
- [ ] `CCTV_MEDIAMTX_USER/PASS` diisi; `CCTV_HLS_BASE` internal + HLS origin dipersempit
- [ ] `scripts/backup-db.sh` diverifikasi restore setidaknya 1×

## Penting, bisa dikerjakan sekarang

- [x] `cctv:health-check` mengukur durasi per batch (log `cctv:health-check batch` + total detikan di output; tesnya di `CctvHealthCheckTest`) — selesai 2026-11-25
- [x] ~~N+1 formal audit + tes query-count untuk list 500+ item (dapur/cctv list)~~ → selesai 2026-11-24 lewat `NoLazyLoadingTest`
- [x] ~~IP dev server hardcode di 6 file~~ → selesai 2026-11-25: `vite.config.js` kini membaca `APP_URL` (`.env`), `public/hot` dan `public/fonts-manifest.dev.json` nyatanya di-generate plugin (bukan editable manual; README sebelumnya menyebut `public/hot` manual — salah). Yang tersisa hanya `.env`, `capacitor.config.json` (JSON, tak bisa baca env), dan chip saran di `public/index.html`; README sudah diperbaiki.
- [ ] Perbaiki salah ketik/inkonsistensi dokumen lama yang tidak otomatis tercover root docs

## Tier 2 (sesuai arsitektur 111)
- Deploy strategy (blue/green / rolling), on-call, capacity planning, runbook, DR/failover, on-call drill, log aggregation, metrics (queue, probe rate), alerting playbooks, webhooks → semua butuh server produksi (belum). SSRF mitigation (IP allowlist) menunggu environment produksi (menutup testing RTSP lokal).

## Keputusan yang berlaku
- Pull RTSP, bukan push; MediaMTX sebagai proxy HLS; tidak ada rekaman (NVR hardware tim).
- Server pusat adalah satu-satunya yang mengakses RTSP dapur; pengawas tidak punya akses langsung.
- WIB (`Asia/Jakarta`); tidak ada konversi timezone.
- Tidak menggunakan Redis/Horizon/Pulse/Telescope saat ini.
- Tidak ada fitur AI/LLM; dok AI di root adalah panduan saja.

## Catatan pengguna
- "Data sekarang masih dev" — perubahan destruktif boleh, tapi backup dulu (`scripts/backup-db.sh`).
- User menangani workaround ISP/NAT sendiri untuk RTSP port-forward.
- Dashboard pimpinan (`pimpinan`/`kepala-dapur`) sengaja read-only minimal; desain penuh nanti.

## Rilis & prioritas teknis

Disinkronkan dari `IMPLEMENTATION_PLAN.md` (dihapus, isi digabung ke sini).

**Urutan rilis**
1. **Rilis dev (sekarang)** — kode hijau, dokumen root lengkap, tools lokal jalan (`php artisan serve`, MediaMTX, worker, scheduler).
2. **Pilot 1 dapur** — 1 dapur dengan IP publik + port-forward 554 diverifikasi menyeluruh: preview CCTV (WHEP/HLS), health check nyata, FCM alert, skenario token RTSP kedaluwarsa. Backup/restore drill dilakukan sekali.
3. **Pilot ~20 dapur** — amati durasi probe & failure rate; tetapkan jumlah worker (target 5–10); verifikasi tidak ada job timeout.
4. **Produksi penuh ±400 dapur** — TLS + domain, monitoring minimum (queue depth, error rate), jadwal backup harian.
5. **Panen Tier 2** — drill DR, alert playbook, capacity review.

**Milestone & exit criteria**
| Milestone | Kriteria selesai |
|---|---|
| Pilot 1 | 100% probe pilot 1 dapur OK; `/up` 200; backup-restore diverifikasi |
| Pilot 20 | Durasi 1 batch health check < 2 menit; `failed_jobs` kosong; tidak ada 401 token |
| Produksi | SLO: 99% probe harian menampilkan status nyata; alert transisi < 1 mnt |

**Prioritas teknis**
1. TLS/domain + hardening Nginx + `APP_DEBUG=false` (rilis).
2. Monitoring dasar (queue depth, worker mati, `failed_jobs`, log).
3. Dashboard pimpinan (read-only sudah ada; desain penuh menyusul).
4. N+1 audit + pengujian dengan data 400×5.
5. SSRF allowlist (post-prod).

## Tugas aktif: SSO-modul (single login + portal modul + izin per modul) — **SELESAI**
- [x] Instal `spatie/laravel-permission` + publikasi migrasi/config
- [x] Ubah `User` pakai `HasRoles`; tambah `hasModulePermission()` / `getModulePermissions()`
- [x] Migrasi permission tables (model_id string ULID agar cocok `users.id`)
- [x] Buat `PermissionSeeder` (9 izin modul + mapping default per role, idempoten) & daftarkan di `DatabaseSeeder`
- [x] Route `GET /portal` + `PortalController` + view `portal/index.blade.php` (kartu dari permission, state kosong; daftar modul jadi static `PortalController::allModules/allowedModules` yang dipakai bersama header)
- [x] Shell web admin/pimpinan diganti bergaya portal: `x-portal-header` (logo + pengalih modul dropdown + menu akun) + subnav pill horizontal difilter izin, tanpa sidebar; `/portal` memakai shell yang sama
- [x] Ganti guard route modul (admin/pimpinan) tetap `role:*` sebagai gatekeeper platform; permission mengatur portal + sinkronisasi user
- [x] `DashboardController@index`: web → `/portal`, mobile → dashboard per role
- [x] `AdminController`: form buat/edit user pilihan izin modul (`permissions[]`) + `syncPermissions` + jaring pengaman `module.users`
- [x] Tombol "Portal Pegawai" di landing (`/`), redirect landing login → `/portal` untuk web
- [x] Tes `tests/Feature/SsoModulTest.php` (15 tes, semua hijau)
- [x] Pint (format agent) + full test suite (tidak ada regresi baru)
- [x] Dokumen root sinkron: PRD, ARCHITECTURE, APP_FLOW, API, DATABASE, SECURITY, CODE_STYLE, ENV, TESTING, CHANGELOG, TASKS, README, DESIGN_SYSTEM
- [x] Commit semua perubahan ke branch `feature/sso` (done)

## Tugas aktif: Pivot SSO-divisi (4 divisi baru + 4 modul + onboarding) — **SELESAI**
- [x] 4 peran divisi baru: `humas`, `sdm`, `organisasi`, `mitra` (role + migration + seeder)
- [x] 9 izin modul total: `module.users`, `module.dapur`, `module.cctv`, `module.cctv_anomalies`, `module.reports`, `module.settings`, `module.berita`, `module.pegawai`, `module.organisasi`
- [x] Modul Berita (Humas): `BeritaController`, `BeritaPolicy`, migration `beritas`, factory, views, routes, `BeritaTest` (10 tes)
- [x] Modul Pegawai (SDM): `PegawaiController` (via sdm/pegawai), `PegawaiPolicy` + `PegawaiDapurPolicy`, migration `pegawais` + `pegawai_dapur`, factory, views, routes, `OrganisasiTest` (termasuk pegawai)
- [x] Modul Organisasi: `UnitOrganisasiController` + `ProgramPembinaanController`, `UnitOrganisasiPolicy` + `ProgramPembinaanPolicy`, migration `unit_organisasi` + `program_pembinaan`, factory, views, routes, `OrganisasiTest` (10 tes)
- [x] Modul Dapur Mitra (Mitra): `MitraDapurController`, `DapurPolicy` + `scopeForUser()` fail-closed, migration `dapurs` + `mitra_id`/`status_verifikasi`, `MitraDapurTest` (8 tes)
- [x] Onboarding akun divisi: `AdminController` updateUser + storeUser (role divisi + is_active + must_change_password), `MustChangePasswordMiddleware`, email undangan (link reset password), `AuthController` showChangePassword/updateChangePassword, `OnboardingTest` (8 tes/32 assertions)
- [x] Policy divisi: `BeritaPolicy`, `PegawaiPolicy`, `PegawaiDapurPolicy`, `UnitOrganisasiPolicy`, `ProgramPembinaanPolicy`, `DapurPolicy` (6 policy baru)
- [x] `SECURITY.md`: matriks 9 role × 9 modul, fail-closed, onboarding security
- [x] Tes keamanan: `SecurityTest` (mitra→dapur lain, divisi→modul lain, 403, API published only)
- [x] Tes divisi: `RoleDivisiTest`, `MitraDapurTest`, `OrganisasiTest`, `BeritaTest`, `OnboardingTest`
- [x] Dokumen root sinkron: PRD, ARCHITECTURE, APP_FLOW, DATABASE, SECURITY, TESTING, CHANGELOG, TASKS, README, DESIGN_SYSTEM
- [x] `ENV.md`: catatan kebutuhan mailer produksi
- [x] Commit ke `feature/sso`, push, PR ke master, merge

**Yang TIDAK dikerjakan di rilis ini**
- Tidak ada AI/LLM features.
- Tidak ada WebSocket/notifikasi real-time (FCM saja).
- Tidak ada auto-scaling worker (compose scale manual).
- Tidak ada monitoring observability stack lengkap (Pulse/Telescope/OpenTelemetry) — dipantau manual dulu.
