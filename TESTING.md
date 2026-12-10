# TESTING — Strategi & status tes

**Status**: aktif · 2026-12-10 · suite harus lulus penuh (angka tes mengikuti keluaran `vendor/bin/pest`)

## Stack
Pest v5 + phpunit v13 (region PHP 8.3/8.5), `sqlite :memory:` (`phpunit.xml`), `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`, `BCRYPT_ROUNDS=4`. `CCTV_HLS_BASE` & `CCTV_MEDIAMTX_API` dipaksa kosong (test hermetic; tidak menyentuh network nyata).

## Struktur
```
tests/Feature/    AuthTest, LoginRateLimitTest, CctvTest, CctvHealthCheckTest,
                 MediaMtxClientTest, DapurTest, LaporanTest, ExampleTest,
                 CctvAnomalyReportTest, PengawasSettingsTest,
                 RoleReadOnlyPageTest, MobileApiTest, InspeksiExportTest,
                 AdminDashboardTest, UserSoftDeleteTest, NoLazyLoadingTest,
                 SsoModulTest, BeritaTest, MitraDapurTest, OrganisasiTest,
                 RoleDivisiTest, SecurityTest, OnboardingTest
tests/Unit/       ExampleTest
tests/Pest.php, tests/TestCase.php
```

## Menjalankan
```
vendor/bin/pest                 # semua
vendor/bin/pest tests/Feature/CctvTest.php
php artisan test --compact      # lewat artisan
vendor/bin/pint --dirty --format agent   # wajib setelah ubah PHP
```

## Yang ditest
- Cctv CRUD, sync MediaMTX path (mock), stream_url derivation (kosong bila `CCTV_HLS_BASE` kosong).
- Health check job: dispatch `cctv:health-check` mengisi `last_checked_at`; probe sukses/gagal; transisi status; alert hanya saat transisi ke offline.
- Auth: login, logout, wrong password, akun soft-deleted, pengawas web-block, pimpinan/kepala-dapur dashboard ok, rate limit 429 setelah 5 salah (login, forgot-password, reset-password, ganti password per user) dan 429 pada API mobile setelah 30 request/menit.
- Policy: `BeritaPolicy`, `CctvAnomalyReportPolicy`, `DapurPolicy`, `LaporanPolicy`, `PegawaiPolicy`, `PegawaiDapurPolicy`, `ProgramPembinaanPolicy`, `UnitOrganisasiPolicy`; akses dapur/CCTV per user lewat `User::canAccessDapur()` di controller (bukan policy).
- Halaman dapur create/edit render (config `banten`), dan pagination view list dapur.
- Halaman role read-only (pimpinan/kepala-dapur) memakai view admin yang sama: link/aksi harus ber-prefix rute aktif, bukan `admin.*` (`RoleReadOnlyPageTest`).
- Laporan: validasi, submit, list, ekspor.
- SSO-modul (`SsoModulTest`): `/portal` butuh auth; portal hanya tampilkan kartu sesuai izin; gate modul (200/403); redirect intended setelah login; dashboard web → `/portal`; dashboard mobile → dashboard per role; jaring pengaman `module.users`; fail-closed bila user tanpa izin.
- Modul Berita (`BeritaTest`): CRUD berita, slug unik, status draft/published, policy gate.
- Modul Pegawai (`OrganisasiTest`): CRUD pegawai, relasi pegawai-dapur, policy gate.
- Modul Organisasi (`OrganisasiTest`): CRUD Unit Organisasi + Program Pembinaan, policy gate.
- Modul Dapur Mitra (`MitraDapurTest`): CRUD dapur mitra, scopeForUser fail-closed, status verifikasi.
- Keamanan (`SecurityTest`): tes negatif — mitra → dapur lain (scopeForUser fail-closed), divisi → modul divisi lain (403), user tanpa izin → 403, API publik hanya published.
- Onboarding akun divisi (`OnboardingTest`): admin membuat akun divisi + undangan email, login wajib ganti password, akun nonaktif ditolak.

## Yang TIDAK ditest (jujur)
- Halaman error custom 404/500 (belum dibuat).
- Integrasi FCM nyata (selalu di-mock).
- UI JS (tanpa browser/Playwright).
- Geofence Hriversine eksak jarak (unit test sebaiknya ditambah — lihat `TASKS.md`).
- N+1 query count (belum ada tes `DB::assertQueryCount`).

## Riwayat perbaikan penting
2026-11-18: view `pimpinan.dashboard`, `kepala-dapur.dashboard`, `pimpinan/kepala-dapur.settings` dibuat → 3 tes gagal hilang; `LaporanFactory` dibuat → `LaporanTest` hijau; `DapurTest` diselaraskan (`Data Dapur`); `user_can_login` dibandingkan lewat `(string) getKey()`; `AdminController::dashboard` relation `user`→`createdBy` diperbaiki.

## CI
GitHub Actions `.github/workflows/ci.yml`: Pint `--test` + full suite.