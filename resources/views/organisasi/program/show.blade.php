@extends('organisasi.layouts.app', ['pageTitle' => 'Detail Program'])

@section('content')
<x-admin::page-heading title="Detail Program Pembinaan" subtitle="{{ $program->nama }}">
    <x-slot:actions>
        <a href="{{ route('organisasi.program.index') }}" class="btn btn-secondary">
            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            <span>Kembali</span>
        </a>
        @if (auth()->user()->role === 'organisasi' || auth()->user()->role === 'admin')
            <a href="{{ route('organisasi.program.edit', $program) }}" class="btn btn-primary">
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
                <h2 class="text-lg font-semibold text-[var(--color-secondary)]">{{ $program->nama }}</h2>
                <span class="text-xs uppercase font-bold tracking-wider px-2 py-0.5 rounded-full border {{ match($program->status) { 'draft' => 'border-[var(--color-warning)] text-[var(--color-warning)]', 'berjalan' => 'border-[var(--color-success)] text-[var(--color-success)]', default => 'border-[var(--color-text-muted)] text-[var(--color-text-muted)]' } }}">{{ ucfirst($program->status) }}</span>
            </div>
        </div>
    </x-slot:head>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-[var(--color-surface)] p-4 rounded-xl">
            <h3 class="text-xs font-bold uppercase text-[var(--color-text-muted)] mb-3">Unit Organisasi</h3>
            <p class="text-sm text-[var(--color-text)]">
                <a href="{{ route('organisasi.unit.show', $program->unit) }}" class="text-[var(--color-secondary)] hover:underline">{{ $program->unit->nama }}</a>
            </p>
        </div>

        <div class="bg-[var(--color-surface)] p-4 rounded-xl">
            <h3 class="text-xs font-bold uppercase text-[var(--color-text-muted)] mb-3">Pembina</h3>
            <p class="text-sm text-[var(--color-text)]">{{ $program->pembina }}</p>
        </div>

        <div class="bg-[var(--color-surface)] p-4 rounded-xl">
            <h3 class="text-xs font-bold uppercase text-[var(--color-text-muted)] mb-3">Periode</h3>
            <p class="text-sm text-[var(--color-text)]">
                {{ $program->periode_mulai?->format('d M Y') }} s/d {{ $program->periode_selesai?->format('d M Y') }}
            </p>
        </div>

        <div class="bg-[var(--color-surface)] p-4 rounded-xl">
            <h3 class="text-xs font-bold uppercase text-[var(--color-text-muted)] mb-3">Target Sasaran</h3>
            <p class="text-sm text-[var(--color-text)]">
                @if ($program->target_sasaran)
                    {{ $program->target_sasaran }}
                @else
                    <span class="text-[var(--color-text-muted)]">-</span>
                @endif
            </p>
        </div>
    </div>

    <div class="mt-6">
        <h3 class="text-xs font-bold uppercase text-[var(--color-text-muted)] mb-3">Deskripsi</h3>
        <div class="bg-[var(--color-surface)] p-4 rounded-xl">
            <p class="text-sm text-[var(--color-text)] whitespace-pre-wrap">
                @if ($program->deskripsi)
                    {{ $program->deskripsi }}
                @else
                    <span class="text-[var(--color-text-muted)]">-</span>
                @endif
            </p>
        </div>
    </div>
</x-admin::panel>
@endsection
