@extends('layouts.base', ['pageTitle' => 'Portal Pegawai', 'bodyClass' => 'bg-[var(--color-background)] text-[var(--color-text)] py-8'])

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-bold text-[var(--color-secondary)] mb-2">Portal Pegawai</h1>
        <p class="text-[var(--color-text-muted)] text-sm sm:text-base">
            Pilih modul yang ingin Anda buka. Akses disesuaikan dengan izin yang dimiliki akun Anda.
            Setelah login sekali, berpindah antar modul yang diizinkan tidak memerlukan login ulang.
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
                <a href="{{ route($module['route']) }}"
                   class="group relative block bg-base-100 border border-[var(--color-border)] rounded-xl p-6 hover:border-[var(--color-primary)]/50 hover:shadow-[0_4_12px_rgb(0_0_0_/_0.06)] transition-all duration-200">
                    <div class="w-12 h-12 rounded-lg bg-[var(--color-primary)]/10 flex items-center justify-center mb-3 group-hover:bg-[var(--color-primary)]/20 transition-colors">
                        <svg class="w-6 h-6 text-[var(--color-primary)] group-hover:text-[var(--color-secondary)] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            @php
                                $icons = [
                                    'users' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M23 21v-2a4 4 0 00-3-3.87M7 13H3a2 2 0 01-2-2V5a2 2 0 012-2h4a2 2 0 012 2v1"></path>',
                                    'building' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 10v10a2 2 0 002 2h12a2 2 0 002-2V10M3 10l1 2m0 0 1 2m-1-2h12l1-2m-1 2-1 2m-1-2H7l-1 2m0 0-1 2m-1-2h4l1-2m0 0 1 2m-1-2V7m12 3v10a2 2 0 01-2 2H7a2 2 0 01-2-2V7"></path>',
                                    'camera' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.828-1.215a2 2 0 011.815-1.307A2 2 0 019.315 1.62A2 2 0 0110.474 2a2 2 0 011.859.553l.828 1.215a2 2 0 001.664.89h.93a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>',
                                    'alert-triangle' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>',
                                    'file-text' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>',
                                    'sliders-h' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>',
                                ];
                                echo $icons[$module['key']] ?? $icons['users'];
                            @endphp
                        </svg>
                    </div>
                    <h3 class="text-sm font-semibold text-[var(--color-secondary)] group-hover:text-[var(--color-primary)] transition-colors">{{ $module['label'] }}</h3>
                    <p class="text-[var(--color-text-muted)] text-xs mt-1 line-clamp-2">{{ $module['description'] }}</p>
                    <div class="mt-4 flex items-center justify-between">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-[10px] font-medium bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            Izin dimiliki
                        </span>
                        <svg class="w-4 h-4 text-[var(--color-text-muted)] group-hover:text-[var(--color-primary)] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>
@endsection
