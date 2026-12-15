# FRONTEND_ONBOARDING — Panduan frontend untuk developer baru

**Status**: aktif · 2026-12-15 · sumber: `resources/views`, `resources/js`, `resources/css/app.css`

Panduan untuk developer baru (atau unit usaha baru) yang mulai bekerja di frontend sistem-genta. Bacaan pasangan: `CODE_STYLE.md` (gaya kode) dan `DESIGN_SYSTEM.md` (token & tema).

## Peta folder frontend

```
resources/
├── views/
│   ├── layouts/
│   │   ├── base.blade.php         # Kerangka HTML dasar: <head>, Vite, @stack, <x-toast />
│   │   └── app.blade.php          # Layout tamu (login, landing) — extends base
│   ├── components/
│   │   └── ui/                    # Komponen bersama lintas role/unit → <x-ui::...>
│   ├── admin/                     # Tiap role: layouts + halaman + komponen khusus
│   │   ├── layouts/app.blade.php  # Extends layouts/base; navbar + sidebar + menu
│   │   ├── components/            # Komponen khusus admin → <x-admin::...>
│   │   ├── dashboard.blade.php
│   │   └── cctvs/ dapurs/ …       # Halaman per modul
│   ├── pengawas/ kepala-dapur/ …  # Pola sama: layouts/ + components/ + halaman
│   ├── pimpinan/                  # Pinjam layout admin (@extends('admin.layouts.app'))
│   └── auth/                      # Login, lupa/reset password
├── js/
│   ├── app.js                     # Bootstrap: Alpine, toast, service worker
│   ├── components/                # Modul lintas halaman (hls-player, kitchen-filter, …)
│   └── pages/                     # Skrip khusus per halaman/role (admin/, auth/, …)
└── css/
    ├── app.css                    # Token desain + tema daisyUI — satu-satunya rumah warna
    └── vendor.css                 # Override CSS pihak ketiga (Alpine, Leaflet)
```

Alur render satu halaman:

`routes/web.php` → controller → view `{role}/…` yang `@extends('{role}.layouts.app')` → `{role}/layouts/app.blade.php` yang `@extends('layouts.base')`.

- `layouts/base` hanya kerangka: title, meta PWA, Vite, toast.
- `{role}/layouts/app` mengisi header (navbar) dan content (sidebar, menu, `<main>`); menu didefinisikan sebagai array di layout role.
- Halaman `{role}/...` mengisi `@section('page_content')` lalu menyusun UI dari komponen: `<x-ui::…>` (bersama, di `components/ui/`) dan `<x-{role}::…>` (khusus role, di `{role}/components/`, diregistrasi `Blade::anonymousComponentPath` di `AppServiceProvider`).
- `resources/js/components/` dipakai lintas halaman; skrip yang hanya relevan untuk satu halaman/role di `resources/js/pages/`.

## Tiga aturan emas

1. **UI yang sama antar role/unit = komponen bersama `x-ui::`.** Jika tampilan komponen sama di lebih dari satu role/unit, komponennya hidup di `resources/views/components/ui/` dan dipanggil `<x-ui::nama>`. Jangan menyalin markup/komponen antar role; butuh variasi → tambahkan prop di komponen bersama.
2. **Warna/gaya SELALU lewat token/tema (class semantik).** Pakai class yang mengarah ke token di `resources/css/app.css`: `text-primary`, `text-secondary`, `bg-surface`, `border-border`, `text-text-muted`. Dilarang menulis hex baru atau `var(--color-*)` langsung di markup — nilai warna hanya diatur di `app.css`. Modifier tetap dipakai: `hover:bg-surface`, `md:text-text-muted`, `bg-primary/10`.
3. **Semua pesan UI wajib bahasa Indonesia.** Pesan validasi Laravel bersumber dari `lang/id`. Form memakai `novalidate` (pesan error tampil seragam dari server), atribut `required` tetap dipasang, dan error field dirender komponen bersama `x-ui::form-error`.

## Resep: menambah satu halaman baru

Contoh: halaman "Arsip" di area admin.

**1. Route** — daftarkan di grup role di `routes/web.php`:

```php
Route::get('arsip', [AdminController::class, 'arsip'])->name('arsip');
```

**2. Controller** — siapkan data, kembalikan view:

```php
public function arsip(): View
{
    return view('admin.arsip', ['items' => $items]);
}
```

**3. Blade** — buat `resources/views/admin/arsip.blade.php`, extends layout role, isi konten lewat komponen:

```blade
@extends('admin.layouts.app', ['pageTitle' => 'Arsip'])

@section('page_content')
    <x-admin::page-heading title="Arsip" subtitle="Data yang diarsipkan" />

    {{-- susun UI dengan komponen x-ui:: / x-admin:: --}}
@endsection
```

Selesai — navbar, sidebar, dan toast otomatis ikut dari layout. Bila UI-nya nanti dipakai role lain juga, pindahkan ke `x-ui::` (aturan emas 1).

## Catatan multi-unit (arah ke depan)

Menambah unit usaha baru **bukan** membangun halaman baru:

- Tambahkan tema baru di `app.css` (blok `@plugin "daisyui/theme"` tambahan + `data-theme` per unit) — semua warna sudah lewat token/tema, jadi markup tidak berubah.
- Daftarkan menu unit di konfigurasi menu layout.

Belum ada yang perlu dibangun sekarang — ini garis besar arah saja, agar keputusan UI hari ini tidak menutup jalan itu.

## Peta konvensi warna semantik

Class lama (nilai token ditulis langsung di markup) → class semantik baru:

| Class lama | Class baru |
|---|---|
| `text-[var(--color-text-muted)]` | `text-text-muted` |
| `bg-[var(--color-surface)]` | `bg-surface` |
| `border-[var(--color-border)]` | `border-border` |
| `text-[var(--color-primary)]` / `bg-[var(--color-primary)]` | `text-primary` / `bg-primary` |
| `text-[var(--color-secondary)]` | `text-secondary` |

- Modifier dipertahankan apa adanya: `hover:bg-surface`, `md:text-text-muted`, `bg-primary/10`.
- Nama class mengikuti nama token: `--color-surface` → `bg-surface`. Warna tema daisyUI (`primary`, `secondary`, `error`, …) dan token `@theme` custom (`surface`, `border`, `text-muted`, …) sama-sama menghasilkan class utilitas.
- Nilai warna hanya hidup di `app.css`: menambah/mengubah warna = edit token di sana, bukan di markup.
