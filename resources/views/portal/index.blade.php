@extends('admin.layouts.app', ['pageTitle' => 'Portal Pegawai'])

@section('page_content')
<div class="mb-8">
    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--color-secondary)] mb-2">Portal Pegawai</h1>
    <p class="text-[var(--color-text-muted)] text-sm sm:text-base">
        Selamat datang, <span class="font-semibold text-[var(--color-secondary)]">{{ auth()->user()->name }}</span>.
        Pilih modul yang ingin Anda buka. Akses disesuaikan dengan izin yang dimiliki akun Anda —
        setelah login sekali, berpindah antar modul yang diizinkan tidak memerlukan login ulang.
    </p>
</div>

@if (! $hasModules)
    <div class="bg-amber-50 border border-amber-200 rounded-lg p-6 text-center">
        <h2 class="text-lg font-semibold text-amber-800 mb-2">Tidak ada modul yang diizinkan</h2>
        <p class="text-amber-700 text-sm mb-4">Akun Anda belum memiliki izin untuk modul apa pun.</p>
        <p class="text-amber-700 text-sm">Hubungi administrator untuk menambahkan izin modul melalui menu Manajemen Pengguna.</p>
    </div>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach ($modules as $module)
            @php $routeParams = $module['route_params'] ?? []; @endphp
            <a href="{{ route($module['route'], $routeParams) }}"
               class="group relative block bg-base-100 border border-[var(--color-border)] rounded-xl p-6 hover:border-[var(--color-primary)]/50 hover:shadow-[0_4_12px_rgb(0_0_0_/_0.06)] transition-all duration-200">
                <div class="w-12 h-12 rounded-lg bg-[var(--color-primary)]/10 flex items-center justify-center mb-3 group-hover:bg-[var(--color-primary)]/20 transition-colors">
                    <x-heroicon :name="$module['icon']" class="w-6 h-6 text-[var(--color-primary)] group-hover:text-[var(--color-secondary)] transition-colors" />
                </div>
                <h3 class="text-sm font-semibold text-[var(--color-secondary)] group-hover:text-[var(--color-primary)] transition-colors">{{ $module['label'] }}</h3>
                <p class="text-[var(--color-text-muted)] text-xs mt-1 line-clamp-2">{{ $module['description'] }}</p>
                <div class="mt-4 flex items-center justify-between">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-[10px] font-medium bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                        <x-heroicon name="check" class="w-3 h-3" />
                        Izin dimiliki
                    </span>
                    <x-heroicon name="arrow-right" class="w-4 h-4 text-[var(--color-text-muted)] group-hover:text-[var(--color-primary)] transition-colors" />
                </div>
            </a>
        @endforeach
    </div>
@endif
@endsection
