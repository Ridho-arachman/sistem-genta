@extends('organisasi.layouts.app', ['pageTitle' => 'Program Pembinaan'])

@section('content')
<x-admin::page-heading title="Program Pembinaan" subtitle="Kelola program pembinaan per unit organisasi">
    <x-slot:actions>
        <a href="{{ route('organisasi.program.create') }}" class="btn btn-primary">
            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Tambah Program</span>
        </a>
    </x-slot:actions>
</x-admin::page-heading>

<x-admin::panel>
    <x-slot:head>
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
            <div class="flex flex-wrap items-center gap-4">
                <h2 class="text-lg font-semibold text-[var(--color-secondary)]">Daftar Program Pembinaan</h2>
                <span class="text-sm text-[var(--color-text-muted)]">{{ $programs->total() }} program terdaftar</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="relative w-full sm:w-[240px]">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" id="programSearch" placeholder="Cari nama program, pembina, atau unit…"
                           class="w-full pl-10 pr-4 py-2 bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)] focus:border-transparent">
                </div>
            </div>
        </div>
    </x-slot:head>

    <!-- Filter Status & Periode -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 pb-4 border-b border-[var(--color-border)]">
        <div class="flex flex-col gap-1.5">
            <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]">Status</label>
            <select name="status" id="filterStatus"
                    class="select select-bordered text-sm {{ $errors->has('status') ? 'border-[var(--color-error)]' : '' }}">
                <option value="">-- Semua Status --</option>
                <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="berjalan" {{ $status === 'berjalan' ? 'selected' : '' }}>Berjalan</option>
                <option value="selesai" {{ $status === 'selesai' ? 'selected' : '' }}>Selesai</option>
            </select>
        </div>
        <div class="flex flex-col gap-1.5">
            <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]">Periode Mulai</label>
            <input type="date" name="periode_mulai" id="filterPeriodeMulai" value="{{ $periodeMulai }}"
                   class="input input-bordered text-sm">
        </div>
        <div class="flex flex-col gap-1.5">
            <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]">Periode Selesai</label>
            <input type="date" name="periode_selesai" id="filterPeriodeSelesai" value="{{ $periodeSelesai }}"
                   class="input input-bordered text-sm">
        </div>
        <div class="flex flex-col gap-1.5">
            <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]">&nbsp;</label>
            <div class="flex gap-2">
                <button type="button" onclick="applyFilters()" class="btn btn-primary whitespace-nowrap">Terapkan</button>
                <button type="button" onclick="resetFilters()" class="btn btn-secondary whitespace-nowrap">Reset</button>
            </div>
        </div>
    </div>

    @if ($programs->count() > 0)
        <div class="space-y-3">
            @foreach ($programs as $program)
                <article class="p-4 bg-white border border-[var(--color-border)] rounded-xl hover:bg-[var(--color-surface-hover)] transition-colors group cursor-pointer"
                         onclick="location.href='{{ route('organisasi.program.show', $program) }}'">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1 min-w-0">
                            <h3 class="text-[13px] font-extrabold text-[var(--color-secondary)] truncate">{{ $program->nama }}</h3>
                            <div class="text-[11px] text-[var(--color-text-muted)] mt-[5px]">
                                <span>Unit: {{ $program->unit->nama }}</span>
                                <span class="mx-1">·</span>
                                <span>Pembina: {{ $program->pembina }}</span>
                            </div>
                            <div class="text-[11px] text-[var(--color-text-muted)] mt-[2px]">
                                {{ $program->periode_mulai?->format('d M Y') }} s/d {{ $program->periode_selesai?->format('d M Y') }}
                            </div>
                            @if ($program->deskripsi)
                                <p class="text-[11px] text-[var(--color-text-muted)] mt-[7px] line-clamp-2">{{ $program->deskripsi }}</p>
                            @endif
                        </div>
                        <div class="text-right">
                            <span class="text-xs uppercase font-bold tracking-wider px-2 py-0.5 rounded-full border {{ match($program->status) { 'draft' => 'border-[var(--color-warning)] text-[var(--color-warning)]', 'berjalan' => 'border-[var(--color-success)] text-[var(--color-success)]', default => 'border-[var(--color-text-muted)] text-[var(--color-text-muted)]' } }}">{{ ucfirst($program->status) }}</span>
                            @if ($program->target_sasaran)
                                <div class="text-[10px] text-[var(--color-text-muted)] mt-[2px]">Target: {{ $program->target_sasaran }}</div>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="px-4 py-4 border-t border-[var(--color-border)]">
            <x-admin::pagination :paginator="$programs" label="program" />
        </div>
    @else
        <div class="p-12 text-center">
            <svg class="w-12 h-12 mx-auto text-[var(--color-text-muted)] mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <h3 class="text-lg font-semibold text-[var(--color-secondary)] mb-1">Belum Ada Program Pembinaan</h3>
            <p class="text-[var(--color-text-muted)]">Mulai dengan menambahkan program pembinaan pertama</p>
            <a href="{{ route('organisasi.program.create') }}" class="btn btn-primary inline-flex items-center gap-2 mt-4">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Program
            </a>
        </div>
    @endif
</x-admin::panel>
@endsection

@push('scripts')
<script>
    function applyFilters() {
        const status = document.getElementById('filterStatus').value;
        const mulai = document.getElementById('filterPeriodeMulai').value;
        const selesai = document.getElementById('filterPeriodeSelesai').value;
        const params = new URLSearchParams(window.location.search);
        if (status) params.set('status', status); else params.delete('status');
        if (mulai) params.set('periode_mulai', mulai); else params.delete('periode_mulai');
        if (selesai) params.set('periode_selesai', selesai); else params.delete('periode_selesai');
        window.location.search = params.toString();
    }

    function resetFilters() {
        window.location.search = '';
    }
</script>
@endpush
