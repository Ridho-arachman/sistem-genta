# CODE_STYLE — Gaya kode

**Status**: aktif · 2026-12-15

## PHP / Laravel
- PSR-12 dipaksa via **Laravel Pint** (`vendor/bin/pint --dirty --format agent` sebelum commit PHP).
- Selalu pakai kurung kurawal untuk semua branch (`if/else/foreach/match`), termasuk satu baris.
- Constructor property promotion; explicit return type di semua method publik; PHPDoc untuk array shape.
- `Str::ulid()` untuk PK string; `keyType='string'` + `public $incrementing = false` untuk model ULID.
- Route besar di `routes/web.php`; gunakan route model binding; jangan gunakan Facade di tempat yang bisa di-inject.
- Relasi di model; eager loading wajib di list view (`with(...)` / `withCount(...)`).
- Migration: tidak destruktif (kecuali sudah di-backup); FK dengan `cascadeOnDelete`/`nullOnDelete` harus sadar data.

## Blade / frontend
- Tailwind v4 + daisyUI 5. Komponen khusus satu role di `resources/views/{role}/components/`; UI yang sama dipakai lintas role/unit wajib jadi komponen bersama `resources/views/components/ui/` dan dipanggil `<x-ui::nama>` — dilarang menyalin komponen antar role.
- Warna lewat class semantik yang mengarah ke token di `app.css` (`text-primary`, `text-secondary`, `bg-surface`, `border-border`, `text-text-muted`); jangan tulis hex atau `var(--color-*)` baru di markup (pemetaan class lama → baru: `FRONTEND_ONBOARDING.md`).
- Alpine.js untuk interaksi kecil; tidak ada React (meski `@heroicons/react` terpasang, jangan dipakai di Blade).
- Token desain terpusat di `resources/css/app.css` (lihat `DESIGN_SYSTEM.md`).
- `x-toast` untuk notifikasi; pesan validasi inline dirender komponen bersama `x-ui::form-error`.
- SEMUA pesan UI (error/sukses/validasi) wajib bahasa Indonesia — pesan validasi Laravel bersumber dari `lang/id`; form memakai `novalidate`, atribut `required` dipertahankan.

## JavaScript / CSS
- Font self-hosted via `@fontsource/*` (Inter, Space Grotesk, JetBrains Mono).
- `resources/js/components/hls-player.js` untuk preview CCTV (WebRTC/WHEP dulu, `hls.js` dimuat lazy sebagai fallback), `leaflet` untuk peta, `quill` untuk rich text.
- Import CSS: `resources/css/app.css` (Tailwind + daisyUI) dan `resources/css/vendor.css`.
- Jangan inline `<script>` besar baru; modul JS di `resources/js/components/*`.

## Testing
- Pest; `tests/Feature` (HTTP/policy/DB) dan `tests/Unit`.
- RefreshDatabase + sqlite :memory: (default `phpunit.xml`), BCRYPT_ROUNDS=4.
- CCTV/MediaMTX dipaksa mati di env test; tidak boleh mengenai network nyata.
- Jangan hapus/rename tes yang ada tanpa persetujuan.

## Nama & konvensi domain
Indonesia: `dapur`, `pengawas`, `kepala_dapur` (snake), `laporan`, `anomali`. Inggris: nama teknis internal (`Cctv`, `StreamKey`, `HealthCheck`).
