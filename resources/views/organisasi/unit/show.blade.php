@extends('organisasi.layouts.app', ['pageTitle' => 'Detail Unit'])

@section('content')
<x-admin::page-heading title="Detail Unit Organisasi" subtitle="{{ $unit->nama }}">
    <x-slot:actions>
        <a href="{{ route('organisasi.unit.index') }}" class="btn btn-secondary">
            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            <span>Kembali</span>
        </a>
        @if (auth()->user()->role === 'organisasi' || auth()->user()->role === 'admin')
            <a href="{{ route('organisasi.unit.edit', $unit) }}" class="btn btn-primary">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                <span>Ubah</span>
            </a>
        @endif
    </x-slot:actions>
</x-admin::page-heading>

<x-admin::panel>
    <x-slot:head>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-[var(--color-secondary)]">{{ $unit->nama }}</h2>
                <span class="text-xs uppercase font-bold tracking-wider px-2 py-0.5 rounded-full border {{ match($unit->tipe) { 'pembina' => 'border-[var(--color-primary)] text-[var(--color-primary)]', 'pelaksana' => 'border-[var(--color-success)] text-[var(--color-success)]', default => 'border-[var(--color-warning)] text-[var(--color-warning)]' } }}">{{ ucfirst($unit->tipe) }}</span>
            </div>
        </div>
    </x-slot:head>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-[var(--color-surface)] p-4 rounded-xl">
            <h3 class="text-xs font-bold uppercase text-[var(--color-text-muted)] mb-3">Induk</h3>
            <p class="text-sm text-[var(--color-text)]">
                @if ($unit->parent)
                    {{ $unit->parent->nama }}
                @else
                    <span class="text-[var(--color-text-muted)]">Tidak ada (Root)</span>
                @endif
            </p>
        </div>

        <div class="bg-[var(--color-surface)] p-4 rounded-xl">
            <h3 class="text-xs font-bold uppercase text-[var(--color-text-muted)] mb-3">Urutan</h3>
            <p class="text-sm text-[var(--color-text)]">{{ $unit->urutan ?? 0 }}</p>
        </div>

        <div class="bg-[var(--color-surface)] p-4 rounded-xl">
            <h3 class="text-xs font-bold uppercase text-[var(--color-text-muted)] mb-3">Keterangan</h3>
            <p class="text-sm text-[var(--color-text)]">
                @if ($unit->keterangan)
                    {{ $unit->keterangan }}
                @else
                    <span class="text-[var(--color-text-muted)]">-</span>
                @endif
            </p>
        </div>

        <div class="bg-[var(--color-surface)] p-4 rounded-xl">
            <h3 class="text-xs font-bold uppercase text-[var(--color-text-muted)] mb-3">Dibuat Pada</h3>
            <p class="text-sm text-[var(--color-text)]">{{ $unit->created_at?->format('d M Y H:i') ?? '-' }}</p>
        </div>
    </div>

    @if ($unit->children->count() > 0)
        <div class="mt-6">
            <h3 class="text-sm font-bold uppercase text-[var(--color-text-muted)] mb-3">Unit Turunan</h3>
            <div class="space-y-2">
                @foreach ($unit->children as $child)
                    <div class="flex items-center gap-2 p-2 bg-white rounded-lg border border-[var(--color-border)]">
                        <span class="text-[10px] text-[var(--color-text-muted)]">▸</span>
                        <a href="{{ route('organisasi.unit.show', $child) }}" class="text-sm text-[var(--color-secondary)] hover:underline">{{ $child->nama }}</a>
                        <span class="ml-auto text-[11px] text-[var(--color-text-muted)]">{{ ucfirst($child->tipe) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if ($unit->programs->count() > 0)
        <div class="mt-6">
            <h3 class="text-sm font-bold uppercase text-[var(--color-text-muted)] mb-3">Program Pembinaan</h3>
            <div class="space-y-2">
                @foreach ($unit->programs as $program)
                    <div class="flex items-center justify-between p-2 bg-white rounded-lg border border-[var(--color-border)]">
                        <div>
                            <a href="{{ route('organisasi.program.show', $program) }}" class="text-sm text-[var(--color-secondary)] hover:underline">{{ $program->nama }}</a>
                            <p class="text-[11px] text-[var(--color-text-muted)]">{{ $program->periode_mulai?->format('d M Y') }} s/d {{ $program->periode_selesai?->format('d M Y') }}</p>
                        </div>
                        <span class="text-xs uppercase font-bold tracking-wider px-2 py-0.5 rounded-full border {{ match($program->status) { 'draft' => 'border-[var(--color-warning)] text-[var(--color-warning)]', 'berjalan' => 'border-[var(--color-success)] text-[var(--color-success)]', default => 'border-[var(--color-text-muted)] text-[var(--color-text-muted)]' } }}">{{ ucfirst($program->status) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</x-admin::panel>
@endsection
