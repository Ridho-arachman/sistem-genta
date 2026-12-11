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

@php $activeRoomId = auth()->user()?->activeRoom?->id; @endphp

@if (! empty($rooms))
    <section class="mb-10">
        <h2 class="text-lg font-semibold text-[var(--color-secondary)] mb-4">Ruang Kerja Anda</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($rooms as $room)
                @php $isActiveRoom = $activeRoomId && $room['room']->id === $activeRoomId; @endphp
                <form action="{{ route('room.switch') }}" method="POST" class="h-full">
                    @csrf
                    <input type="hidden" name="room_id" value="{{ $room['room']->id }}">
                    <button type="submit" @if ($isActiveRoom) aria-current="true" @endif
                            class="w-full h-full text-left rounded-xl border border-[var(--color-border)] bg-base-100 p-6 hover:border-[var(--color-primary)]/50 hover:shadow-[0_4px_12px_rgb(0_0_0_/_0.06)] transition-all duration-200">
                        <div class="flex items-start justify-between gap-2">
                            <span class="block text-sm font-semibold text-[var(--color-secondary)]">{{ $room['room']->nama }}</span>
                            <span class="flex shrink-0 flex-wrap items-center justify-end gap-2">
                                <span class="inline-flex items-center rounded bg-[var(--color-surface)] px-2 py-0.5 text-[10px] font-medium text-[var(--color-text-muted)]">{{ $room['room']->kode }}</span>
                                @if ($isActiveRoom)
                                    <span class="inline-flex items-center gap-1 rounded bg-[var(--color-primary)]/10 px-2.5 py-0.5 text-[10px] font-medium text-[var(--color-primary)]">
                                        <x-heroicon name="check" class="w-3 h-3" />
                                        Ruangan aktif
                                    </span>
                                @endif
                            </span>
                        </div>
                        <span class="mt-1 block text-xs text-[var(--color-text-muted)]">{{ $room['room']->tipe_label }}</span>
                        <span class="mt-3 flex flex-wrap items-center gap-4 text-[11px] text-[var(--color-text-muted)]">
                            <span><span class="font-semibold text-[var(--color-secondary)]">{{ $room['stats']['berita'] }}</span> Berita</span>
                            <span><span class="font-semibold text-[var(--color-secondary)]">{{ $room['stats']['pegawai'] }}</span> Pegawai</span>
                            <span><span class="font-semibold text-[var(--color-secondary)]">{{ $room['stats']['dapur'] }}</span> Dapur</span>
                            <span><span class="font-semibold text-[var(--color-secondary)]">{{ $room['stats']['unit_organisasi'] }}</span> Unit</span>
                        </span>
                        <span class="mt-3 flex flex-wrap items-center gap-2">
                            @foreach ($room['modules'] as $moduleCode)
                                <span class="inline-flex items-center rounded bg-[var(--color-surface)] px-2 py-0.5 text-[10px] font-medium text-[var(--color-text-muted)]">{{ $moduleCode }}</span>
                            @endforeach
                        </span>
                        <span class="mt-2 flex flex-wrap items-center gap-2">
                            @foreach ($room['roles'] as $role)
                                <span class="inline-flex items-center gap-1 rounded bg-[var(--color-primary)]/10 px-2.5 py-0.5 text-[10px] font-medium text-[var(--color-primary)]">
                                    <x-heroicon name="shield" class="w-3 h-3" />
                                    {{ $role }}
                                </span>
                            @endforeach
                        </span>
                    </button>
                </form>
            @endforeach
        </div>
    </section>
@endif

<section>
    <h2 class="text-lg font-semibold text-[var(--color-secondary)] mb-4">Akses Cepat Modul</h2>
    @if (! $hasModules)
        <div class="bg-amber-50 border border-amber-200 rounded-lg p-6 text-center">
            <h3 class="text-lg font-semibold text-amber-800 mb-2">Tidak ada modul yang diizinkan</h3>
            <p class="text-amber-700 text-sm mb-4">Akun Anda belum memiliki izin untuk modul apa pun.</p>
            <p class="text-amber-700 text-sm">Hubungi administrator untuk menambahkan izin modul melalui menu Manajemen Pengguna.</p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($modules as $module)
                <a href="{{ route($module['route']) }}"
                   class="group relative block bg-base-100 border border-[var(--color-border)] rounded-xl p-6 hover:border-[var(--color-primary)]/50 hover:shadow-[0_4px_12px_rgb(0_0_0_/_0.06)] transition-all duration-200">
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
</section>
@endsection