@extends('organisasi.layouts.app', ['pageTitle' => 'Struktur Organisasi'])

@section('content')
<x-admin::page-heading title="Struktur Organisasi" subtitle="Kelola unit organisasi dan hierarki unit">
    <x-slot:actions>
        <a href="{{ route('organisasi.unit.create') }}" class="btn btn-primary">
            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Tambah Unit</span>
        </a>
    </x-slot:actions>
</x-admin::page-heading>

<x-admin::panel>
    <x-slot:head>
        <h2 class="text-lg font-semibold text-[var(--color-secondary)]">Daftar Unit Organisasi</h2>
        <span class="text-sm text-[var(--color-text-muted)]">{{ count($units) }} unit terdaftar</span>
    </x-slot:head>

    <div class="space-y-2">
        @forelse ($units as $unit)
            <?php $depth = $unit->depth(); ?>
            <?php $indentClass = 'pl-' . ($depth * 4); ?>
            <article class="flex items-center justify-between p-3 bg-white border border-[var(--color-border)] rounded-xl hover:bg-[var(--color-surface-hover)] transition-colors group">
                <div class="flex items-center gap-2 flex-1 min-w-0 {{ $indentClass }}">
                    <span class="text-sm font-medium text-[var(--color-text)] truncate" title="{{ $unit->nama }}">{{ $unit->nama }}</span>
                    <span class="text-xs uppercase font-bold tracking-wider px-2 py-0.5 rounded-full border {{ $unit->tipeBadgeClass }}">{{ $unit->tipeLabel }}</span>
                </div>
                <div class="flex items-center gap-2">
                    @if (auth()->user()->role === 'organisasi' || auth()->user()->role === 'admin')
                        <a href="{{ route('organisasi.unit.edit', $unit) }}" class="w-7 h-7 grid place-items-center rounded-lg text-[var(--color-text-muted)] hover:bg-[var(--color-primary)]/10 hover:text-[var(--color-primary)] transition-colors" title="Ubah">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </a>
                        <button type="button"
                                x-on:click.stop="$dispatch('open-delete-modal', { url: '/ruang/organisasi/unit/' + '{{ $unit->id }}', name: '{{ $unit->nama }}' })"
                                class="w-7 h-7 grid place-items-center rounded-lg text-[var(--color-text-muted)] hover:bg-[#FEF2F2] hover:text-[#EF4444] transition-colors" title="Hapus"
                                :aria-label="'Hapus ' + '{{ $unit->nama }}'">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                        </button>
                    @endif
                </div>
            </article>
        @empty
        <div class="p-12 text-center">
            <svg class="w-12 h-12 mx-auto text-[var(--color-text-muted)] mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <h3 class="text-lg font-semibold text-[var(--color-secondary)] mb-1">Belum Ada Unit Organisasi</h3>
            <p class="text-[var(--color-text-muted)]">Mulai dengan menambahkan unit organisasi pertama</p>
            <a href="{{ route('organisasi.unit.create') }}" class="btn btn-primary inline-flex items-center gap-2 mt-4">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Unit
            </a>
        </div>
        @endforelse
    </div>
</x-admin::panel>

<!-- Alpine Delete Modal -->
<x-admin::confirm-modal event="open-delete-modal" title="Hapus Unit Organisasi" confirm-label="Hapus" confirm-class="btn btn-primary" method="DELETE">
    <x-slot:icon>
        <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
    </x-slot:icon>
    <x-slot:description>
        Unit <span x-text="name" class="font-semibold"></span> dan semua program pembinaan di dalamnya akan dihapus. Tindakan ini tidak bisa dibatalkan.
    </x-slot:description>
</x-admin::confirm-modal>
@endsection
