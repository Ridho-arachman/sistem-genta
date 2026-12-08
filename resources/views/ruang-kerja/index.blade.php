@extends('admin.layouts.app', ['pageTitle' => 'Ruang Kerja Divisi'])

@section('page_content')
<div class="mb-8">
    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--color-secondary)] mb-2">
        Ruang Kerja · <span class="text-[var(--color-primary)]">{{ ucfirst($divisi) }}</span>
    </h1>
    <p class="text-[var(--color-text-muted)] text-sm sm:text-base">
        Selamat datang, <span class="font-semibold text-[var(--color-secondary)]">{{ $user->name }}</span>.
        Berikut ringkasan data yang tersedia untuk divisi <strong>{{ ucfirst($divisi) }}</strong>.
    </p>
</div>

@if (count($cards) === 0)
    <div class="bg-amber-50 border border-amber-200 rounded-lg p-6 text-center">
        <h2 class="text-lg font-semibold text-amber-800 mb-2">Tidak ada kartu yang ditampilkan</h2>
        <p class="text-amber-700 text-sm mb-4">Akun Anda belum memiliki izin untuk modul apa pun pada divisi ini.</p>
    </div>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @foreach ($cards as $card)
            <div class="bg-base-100 border border-[var(--color-border)] rounded-xl p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[var(--color-text-muted)] text-xs font-medium uppercase tracking-wider mb-1">{{ $card['label'] }}</p>
                        <p class="text-3xl font-bold text-[var(--color-secondary)]">{{ $card['count'] }}</p>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-[var(--color-primary)]/10 flex items-center justify-center text-[var(--color-primary)]">
                        <x-heroicon name="chart-bar" class="w-5 h-5" />
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
