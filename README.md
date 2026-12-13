<div align="center">

<img src="public/logo.png" alt="GENTA Pangan Banten" width="120">

# GENTA Pangan Banten

**Sistem Pengawasan Dapur MBG (Makan Bergizi Gratis) — Provinsi Banten**

[![CI](https://github.com/Ridho-arachman/sistem-genta/actions/workflows/ci.yml/badge.svg)](https://github.com/Ridho-arachman/sistem-genta/actions/workflows/ci.yml)
[![Security](https://github.com/Ridho-arachman/sistem-genta/actions/workflows/security.yml/badge.svg)](https://github.com/Ridho-arachman/sistem-genta/actions/workflows/security.yml)

[![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-4169E1?logo=postgresql&logoColor=white)](https://www.postgresql.org/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![Pest](https://img.shields.io/badge/Pest-5-8B5CF6?logo=php&logoColor=white)](https://pestphp.com/)
[![Release](https://img.shields.io/github/v/release/Ridho-arachman/sistem-genta?logo=github&label=release)](https://github.com/Ridho-arachman/sistem-genta/releases)
[![License](https://img.shields.io/badge/License-Internal-lightgrey)](#lisensi)

</div>

---

## Tentang

GENTA Pangan Banten adalah sistem pengawasan operasional program Makan Bergizi Gratis (MBG) di Provinsi Banten: pendataan dapur dan CCTV, health check kamera otomatis, alur laporan pengawas hingga tindak lanjut anomali, serta API untuk aplikasi mobile pengawas — dalam satu aplikasi web internal.

Sistem dipakai empat peran: `admin` (kelola seluruh data), `pimpinan` (pemantauan dan ekspor), `pengawas` (laporan lapangan, via aplikasi mobile), dan `kepala_dapur` (status dapur sendiri, via aplikasi mobile). Detail produk dan peran: [docs/PRD.md](docs/PRD.md).

Status saat ini: **pengembangan menuju pilot** — belum dipakai penuh di produksi. Urutan rilis dan sisa pekerjaan dilacak di [docs/TASKS.md](docs/TASKS.md) serta [board Kanban](https://github.com/users/Ridho-arachman/projects/17); riwayat perubahan ada di [CHANGELOG.md](CHANGELOG.md).

## Mulai cepat

- **Dev Docker** (disarankan): `./scripts/dev.sh` (alias panjangnya: `docker compose --env-file .env.dev -f docker-compose.yml -f docker-compose.dev.yml up -d --build`), lalu buka `http://localhost:8000`. Matikan dengan `./scripts/dev.sh stop` — lihat [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md)
- **Dev lokal tanpa Docker**: `php artisan serve` + `queue:work` + `schedule:work` + MediaMTX — lihat [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md)
- **Tes**: `php artisan test --compact` — lihat [docs/TESTING.md](docs/TESTING.md)
- **Konfigurasi env**: lihat [docs/ENV.md](docs/ENV.md)

## Dokumentasi

Dokumen topik ada di [`docs/`](docs); root hanya menyimpan dokumen tetap berikut:

| File | Isi |
| --- | --- |
| [AGENTS.md](AGENTS.md) / [CLAUDE.md](CLAUDE.md) | Instruksi agent (Laravel Boost + peta dokumentasi) |
| [CHANGELOG.md](CHANGELOG.md) | Riwayat rilis (Keep a Changelog) |
| [SECURITY.md](SECURITY.md) | Kebijakan & catatan keamanan |

| Dokumen | Topik |
| --- | --- |
| [docs/PRD.md](docs/PRD.md) | Produk: kebutuhan, peran, fitur, non-goals, skala/SLA |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Arsitektur, topologi, TRD (runtime & paket), teknologi, struktur direktori |
| [docs/APP_FLOW.md](docs/APP_FLOW.md) | Alur aplikasi per modul + status error (ERROR_STATES) |
| [docs/API.md](docs/API.md) | Endpoint web & mobile, rate limit, error model |
| [docs/DATABASE.md](docs/DATABASE.md) | Skema tabel & migrasi penting |
| [docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md) | Token desain, komponen, responsif |
| [docs/PERFORMANCE.md](docs/PERFORMANCE.md) | Anggaran performa, runbook queue, biaya & rate limit |
| [docs/ENV.md](docs/ENV.md) | Variabel environment & aturan env per mode |
| [docs/TESTING.md](docs/TESTING.md) | Strategi & cakupan tes |
| [docs/CODE_STYLE.md](docs/CODE_STYLE.md) | Gaya kode & konvensi penamaan |
| [docs/TASKS.md](docs/TASKS.md) | Backlog, keputusan, rencana rilis (IMPLEMENTATION_PLAN) |
| [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) | Menjalankan dev (lokal/Docker), akun awal, build mobile, rilis |
| [docs/AI.md](docs/AI.md) | Panduan fitur AI (belum ada fitur AI aktif) |

## Lisensi

Aplikasi internal GENTA Pangan Banten. Seluruh hak penggunaan diatur oleh organisasi pengelola.
