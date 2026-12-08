@extends('admin.layouts.app', ['pageTitle' => 'Ruang Kerja Divisi'])

@php
    $divisiLabel = ucfirst($divisi);
    $divisiDescriptions = [
        'humas' => 'Kelola berita dan informasi publik divisi Humas.',
        'sdm' => 'Kelola data pegawai dan administrasi divisi SDM.',
        'organisasi' => 'Kelola unit organisasi dan struktur divisi Organisasi.',
        'mitra' => 'Pantau data dapur mitra yang terdaftar.',
    ];
    $cardIcons = [
        'berita' => 'newspaper',
        'pegawai' => 'user',
        'organisasi' => 'building-office',
        'dapur' => 'building',
    ];
@endphp

@section('page_content')
<div class="mb-8">
    <p class="text-[var(--color-text-muted)] text-xs font-semibold uppercase tracking-wider mb-1">Ruang Kerja</p>
    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--color-secondary)] mb-2">
        Divisi <span class="text-[var(--color-primary)]">{{ $divisiLabel }}</span>
    </h1>
    <p class="text-[var(--color-text-muted)] text-sm sm:text-base">
        Selamat datang, <span class="font-semibold text-[var(--color-secondary)]">{{ $user->name }}</span>.
        {{ $divisiDescriptions[$divisi] ?? 'Ringkasan jobdesk divisi Anda.' }}
    </p>
</div>

@if (count($cards) === 0)
    <div class="bg-amber-50 border border-amber-200 rounded-lg p-6 text-center">
        <h2 class="text-lg font-semibold text-amber-800 mb-2">Belum ada jobdesk untuk divisi ini</h2>
        <p class="text-amber-800 text-sm mb-4">Akun Anda belum memiliki izin untuk modul apa pun pada divisi {{ $divisiLabel }}.</p>
        <p class="text-amber-800 text-sm">Hubungi administrator untuk menambahkan izin modul melalui menu Manajemen Pengguna.</p>
    </div>
@else
    <nav aria-label="Jobdesk divisi {{ $divisiLabel }}" class="mb-6 border-b border-[var(--color-border)]">
        <ul class="flex items-center gap-1 overflow-x-auto py-2">
            @foreach ($cards as $card)
                <li class="shrink-0">
                    <a href="#jobdesk-{{ $card['key'] }}"
                       class="flex items-center gap-2 rounded-full px-3 py-1.5 text-[13px] font-medium text-[var(--color-text-muted)] transition-colors hover:bg-[var(--color-surface-hover)] hover:text-[var(--color-secondary)]">
                        <x-heroicon :name="$cardIcons[$card['key']] ?? 'chart-bar'" class="h-4 w-4 shrink-0" />
                        <span>{{ $card['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <section aria-label="Ringkasan jobdesk divisi {{ $divisiLabel }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @foreach ($cards as $card)
            <article id="jobdesk-{{ $card['key'] }}" class="bg-base-100 border border-[var(--color-border)] rounded-xl p-6">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-[var(--color-text-muted)] text-xs font-medium uppercase tracking-wider mb-1">{{ $card['label'] }}</h2>
                        <p class="text-3xl font-bold text-[var(--color-secondary)]">{{ $card['count'] }}</p>
                        @if ($card['count'] === 0)
                            <p class="text-[var(--color-text-muted)] text-xs mt-1">Belum ada data</p>
                        @endif
                    </div>
                    <span class="w-10 h-10 rounded-lg bg-[var(--color-primary)]/10 flex items-center justify-center text-[var(--color-primary)] shrink-0" aria-hidden="true">
                        <x-heroicon :name="$cardIcons[$card['key']] ?? 'chart-bar'" class="w-5 h-5" />
                    </span>
                </div>
            </article>
        @endforeach
    </section>
@endif
@endsection
