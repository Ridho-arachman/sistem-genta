@extends('admin.layouts.app', ['pageTitle' => 'Data Dapur Saya'])

@section('page_content')
<x-admin::page-heading title="Data Dapur Saya" subtitle="Kelola data dapur yang Anda elola" />

<div x-data="dapurList(@js($allKecamatanMap ?? []), @js($dapurData ?? []), @js(route('mitra.dapurs.show', ':id')))">
<x-admin::panel>
    <x-slot:head>
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
            <div class="flex flex-wrap items-center gap-4">
                <h2 class="text-lg font-semibold text-[var(--color-secondary)]">Daftar Dapur</h2>
                <span class="text-sm text-[var(--color-text-muted)]">{{ $dapurs->total() }} dapur terdaftar</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="relative w-full sm:w-[240px]">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" id="dapurSearch" placeholder="Cari nama dapur atau wilayah…"
                           class="w-full pl-10 pr-4 py-2 bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)] focus:border-transparent"
                           x-model="searchQuery"
                           @input="filterDapurs()">
                </div>
                <button type="button" @click="resetFilters" class="btn btn-secondary whitespace-nowrap">Reset</button>
                <a href="{{ route('mitra.dapurs.create') }}" class="btn btn-primary">
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>Tambah Dapur</span>
                </a>
            </div>
        </div>
    </x-slot:head>

    @if ($dapurs->count() > 0)
        <div id="dapurList" class="space-y-3">
            <template x-for="dapur in filteredDapurs" :key="dapur.id">
                <article class="relative group bg-white border border-[var(--color-border)] rounded-2xl p-[18px] hover:border-[var(--color-primary)]/50 hover:shadow-md transition-all duration-200 cursor-pointer flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"
                         @click="goToDetail(dapur.id)">
                    <div class="flex-1 min-w-0">
                        <h3 class="text-[13px] font-extrabold text-[var(--color-secondary)] truncate" x-text="dapur.nama"></h3>
                        <div class="text-[11px] text-[var(--color-text-muted)] mt-[5px] truncate" x-text="dapur.kabupaten_kota + (dapur.kecamatan ? ', Kec. ' + dapur.kecamatan : '')"></div>
                        <div class="w-full bg-[var(--color-surface)] rounded-full h-[5px] mt-[11px] overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="dapur.progress">
                            <div class="bg-[var(--color-primary)] h-full rounded-full transition-[width] duration-300" :style="`width: ${dapur.progress}%`"></div>
                        </div>
                        <div class="flex justify-between text-[10px] text-[var(--color-text-muted)] mt-[7px]">
                            <span x-text="dapur.cctvs_count_online + '/' + dapur.cctvs_count_total + ' kamera online'"></span>
                            <span class="font-medium text-[var(--color-secondary)]" x-text="dapur.progress + '%'"></span>
                        </div>
                        <div class="mt-[7px]">
                            <span class="badge" :class="{ 'badge-success': dapur.statusClass === 'ok', 'badge-warning': dapur.statusClass === 'warn', 'badge-error': dapur.statusClass === 'off' }" x-text="dapur.status"></span>
                            <span class="badge badge-outline ml-2" x-text="'Verifikasi: ' + (dapur.status_verifikasi === 'terverifikasi' ? 'Terverifikasi' : (dapur.status_verifikasi === 'ditolak' ? 'Ditolak' : 'Belum diverifikasi'))"></span>
                        </div>
                    </div>
                    <div class="flex-shrink-0 sm:ml-4">
                        <a href="{{ route('mitra.dapurs.edit', ':id') }}" :href="'{{ route('mitra.dapurs.edit', '__id__') }}'.replace('__id__', dapur.id)"
                           class="btn btn-secondary btn-sm">
                            Edit
                        </a>
                    </div>
                </article>
            </template>

            <template x-if="filteredDapurs.length === 0">
                <div class="p-12 text-center">
                    <svg class="w-12 h-12 mx-auto text-[var(--color-text-muted)] mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <h3 class="text-lg font-semibold text-[var(--color-secondary)] mb-1">Belum Ada Dapur</h3>
                    <p class="text-[var(--color-text-muted)]">Tambahkan dapur pertama Anda untuk mulai mengelola data.</p>
                </div>
            </template>
        </div>

        <div class="px-4 py-4 border-t border-[var(--color-border)]" x-show="filteredDapurs.length > 0">
            <x-admin::pagination :paginator="$dapurs" label="dapur" />
        </div>
    @else
        <x-admin::empty-state title="Belum Ada Dapur" message="Tambahkan dapur pertama Anda untuk mulai mengelola data dapur dan pegawai dapur.">
            <x-slot:action>
                <a href="{{ route('mitra.dapurs.create') }}" class="btn btn-primary inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Tambah Dapur
                </a>
            </x-slot:action>
        </x-admin::empty-state>
    @endif
</x-admin::panel>
</div>
@endsection
