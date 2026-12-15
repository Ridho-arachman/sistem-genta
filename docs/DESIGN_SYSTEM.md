# DESIGN_SYSTEM — GENTA Pangan Banten

**Status**: aktif · 2026-12-15 · sumber: `resources/css/app.css`, `resources/views`

## Token
**Font**: Inter (body), Space Grotesk (heading/display), JetBrains Mono (code) — self-hosted via `@fontsource/*`, tanpa CDN.
**Radii**: selector 1rem, field 0.5rem, box 0.875rem. **Primary**: `#e50000` (gelap `#b20000`, terang `#ff3333`).

### daisyUI theme `genta` (default, `themes: false`)
| Role | Nilai |
|---|---|
| base-100 / base-200 / base-content | `#ffffff` / `#f5f5f5` / `#000000` |
| primary / primary-content | `#e50000` / `#ffffff` |
| secondary / secondary-content | `#000000` / `#ffffff` |
| accent / warning | `#f59e0b` |
| success | `#22c55e` · info `#3b82f6` · error `#ef4444` · neutral `#0f172a` |

### `@theme` custom
`--color-background:#ffffff`, `--color-surface:#f5f5f5`, `--color-surface-hover:#eeeeee`, `--color-border:#e0e0e0`, `--color-text:#000000`, `--color-text-muted:#666666`. Sektor komoditas (landing): `agri-green/light/dark`, `livestock`, `fishery`, `umkm`. Animasi `--animate-fade-up` (keyframes `fade-up`).

Markup memakai **class semantik** yang mengarah ke token di sini — warna tema daisyUI (`text-primary`, `text-secondary`, …) dan token `@theme` custom (`bg-surface`, `border-border`, `text-text-muted`, …) — bukan `var(--color-*)` atau hex yang ditulis langsung di markup. Nilai warna hanya diatur di `app.css`.

## Komponen
- **Layout**: `layouts/base.blade.php` (root + `<x-toast />`), `admin/layouts/app.blade.php`, `pengawas/layouts/app.blade.php`.
- **Admin announcements**: `<x-admin::page-heading>`, `<x-admin::panel>`, `<x-admin::stat-card>`, `<x-admin::table>`, `<x-admin::form-field>`, `<x-admin::empty-state>` (dir `app/Http/...` → `resources/views/admin/components/`, registered `Blade::anonymousComponentPath(...,'admin')`).
- **Pengawas**: `<x-pengawas::page-heading>`, `<x-pengawas::dapur-card>`, `<x-pengawas::foto-upload>`, `<x-pengawas::hasil-indikator>`, dll. (dir `pengawas/components/`, prefix `pengawas`).
- **Umum**: `<x-navbar-web>` / `<x-navbar-app>` / `<x-navbar-guest>`, `<x-heroicon>`, `<x-status-badge>`, `<x-toast>`, `<x-google-map>`, `<x-kitchen-filter>`.
- **Bersama lintas role (`x-ui::`)**: komponen yang sama dipakai beberapa role/unit hidup di `resources/views/components/ui/` dan dipanggil `<x-ui::nama>` (mis. `x-ui::form-error`); komponen khusus role tetap di `{role}/components/` dengan prefix role (`x-admin::*`, `x-pengawas::*`, `x-kepala-dapur::*`).
- **Tombol daisyUI**: `btn btn-primary|btn-secondary|btn-ghost|btn-outline`; **input**: `input input-bordered|select select-bordered`; **badge**: `badge-success|warning|error|outline`; **card**: `card border border-[var(--color-border)] rounded-[14px] bg-base-100`; **progress**: `progress progress-primary`.

## Focus & aksesibilitas
`focus-visible` outline 2px primary di `a, button` (bukan `input` — input pakai ring dari daisyUI/`focus:ring-2`). `html lang="id"`. Sidebar admin: tombol hamburger dengan `aria-expanded`/`aria-label`. Tabel ber-search: `x-data` + `x-model`. **Prinsip**: semua aksi punya label teks atau `aria-label`.

## Anti-pattern (jangan lakukan)
- Menambah font CDN baru.
- Menulis warna hex bebas di Blade — pakai class semantik (`text-primary`, `bg-surface`, …) yang mengarah ke token di `app.css`.
- Inline `<style>`/`<script>` besar di view (gunakan modul di `resources/js`).
- CSS custom di luar `@theme` untuk warna yang sudah ada.

---

## RESPONSIVE — Strategi responsif

**Status**: aktif · 2026-11-23

### Breakpoint (sesuai penggunaan nyata di Blade + JS)
Tailwind default: `sm` (640px), `md` (768px), `lg` (1024px), `xl` (1280px), `2xl`.
Paling sering dipakai `sm:`/`md:`/`lg:`; `xl:` dan `2xl:` tidak dipakai (angka pastinya dicari dengan grep, tidak dicatat di sini supaya tidak basi).
Selain itu ada **arbiter** `max-[900px]:*` pada sidebar admin (off-canvas di bawah 900px) dan `min-[901px]:translate-x-0`.

### Pola nyata
1. **Mobile-first** dengan kelas `sm:`, `md:`, `lg:` (bukan `max-*` untuk sebagian besar komponen).
2. **Admin shell**: sidebar fixed 230px; konten `lg:ml-[230px]`; hamburger `lg:hidden`; konten `pt-[64px]` (navbar fixed 72px, sidebar mulai `top-[72px]`).
3. **Tabel**: dibungkus `overflow-x-auto` di panel; halaman list admin tidak horizontal scroll saat < 640px.
4. **Grid stat**: `grid-cols-2 lg:grid-cols-4` (dashboard), `grid-cols-1 lg:grid-cols-2` (kartu dapur kepala-dapur).
5. **Form**: `grid-cols-1 md:grid-cols-3` untuk input berlabel; label kecil uppercase. `<form>` memakai `novalidate` (atribut `required` dipertahankan); pesan error validasi tampil di bawah field dalam bahasa Indonesia (`@error` / `x-admin::form-field`).
6. **Navbar**: brand text disembunyikan di < `sm:` (tinggal logo), nama user dipotong dengan `max-w-[160px] truncate`.
7. **Landing**: kelas reveal via Alpine `fade-up`.

### Aturan
- Untuk komponen baru, patok: default mobile → `sm:` (tablet kecil) → `md:` (tablet) → `lg:` (desktop). Jangan menambah `xl`/`2xl` kecuali benar-benar perlu.
- Off-canvas butuh `x-data` dan `max-[900px]:translate-x-full` / `-translate-x-full` flip.
- Sidebar harus `overflow-y-auto` dan `fixed top-[72px]`; body tidak scroll horizontal.
- Print style: `@media print` di `app.css` menyembunyikan `header`, `#sidebar`, `#toast` dan menghilangkan background.

### Testing manual minimal
- 360×640 (HP kecil): login, dashboard, list dapur → tidak overflow.
- 768×1024 (tablet): sidebar tetap off-canvas; tabel bisa scroll horizontal di container.
- 1280×800 (laptop): sidebar tampil; `lg:ml-[230px]` aktif.
