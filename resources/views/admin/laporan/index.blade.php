@extends('admin.layouts.app', ['pageTitle' => 'Laporan Pengawasan'])

@section('page_content')
@php $exportRoute = $exportRoute ?? 'admin.inspeksi.export'; @endphp
<x-admin::page-heading title="Laporan Pengawasan" subtitle="Rekap inspeksi dan tindak lanjut">
    <x-slot:actions>
        <a href="{{ route($exportRoute, array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="btn btn-primary">
            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
            Excel
        </a>
        <a href="{{ route($exportRoute, array_merge(request()->query(), ['format' => 'pdf'])) }}" class="btn btn-secondary">
            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
            PDF
        </a>
    </x-slot:actions>
</x-admin::page-heading>

<div x-data="laporanFilter(@js($laporanRows), @js($allKecamatanMap ?? []))">
<x-admin::panel>
    <x-slot:head>
        <div class="flex flex-wrap items-center justify-between gap-4 mb-5 pb-4 border-b border-[var(--color-border)]">
            <h2 class="text-sm font-bold text-[var(--color-secondary)]">Daftar Laporan</h2>
        
            <!-- Wilayah Filter (admin only) -->
            @if (auth()->user()->isAdmin())
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4 pb-4 border-b border-[var(--color-border)]">
                <div class="flex flex-col gap-1.5">
                    <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]">Provinsi</label>
                    <input type="text" value="{{ config('banten.provinsi') }}" class="input input-bordered" readonly>
                    <input type="hidden" name="provinsi" value="{{ config('banten.provinsi') }}">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]" for="filterKabupaten">
                        Kabupaten / Kota <span class="text-xs text-[var(--color-primary)]">*</span>
                    </label>
                    <select id="filterKabupaten" x-model="filter.kabupaten_kota" @change="onKabupatenChange($event.target.value)"
                            class="select select-bordered text-sm">
                        <option value="">-- Pilih Kabupaten/Kota --</option>
                        @foreach ($filterOptions['kabupaten_kota'] as $kab)
                            <option value="{{ $kab }}">{{ $kab }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]" for="filterKecamatan">
                        Kecamatan
                    </label>
                    <select id="filterKecamatan" x-model="filter.kecamatan" @change="applyFilters()"
                            class="select select-bordered text-sm"
                            :disabled="kecamatanOptions.length === 0"
                            x-html="getKecamatanOptionsHtml()">
                    </select>
                </div>
            </div>
            @endif

        <div class="flex flex-wrap gap-3 w-full sm:w-auto">
            <!-- Search -->
            <div class="flex-1 min-w-[200px]">
                <label class="sr-only" for="search">Cari laporan</label>
                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input 
                        id="search" 
                        type="text" 
                        class="input input-bordered border border-[var(--color-border)] w-full pl-10" 
                        placeholder="Cari lokasi, pengawas..." 
                        x-model="search"
                        @input="filterRows()"
                    >
                </div>
            </div>

            <!-- Status Filter -->
            <div class="min-w-[160px]">
                <label class="sr-only" for="filterStatus">Filter status</label>
                <div class="relative">
                    <select
                        id="filterStatus"
                        class="select select-bordered w-full"
                        x-model="statusFilter"
                        @change="filterRows()"
                    >
                        <option value="">Semua Status</option>
                        <template x-for="s in uniqueStatuses" :key="s">
                            <option :value="s" x-text="s"></option>
                        </template>
                    </select>
                </div>
            </div>

            <!-- Date Range -->
            <div class="flex gap-2 min-w-[320px]">
                <label class="sr-only" for="filterFrom">Tanggal mulai</label>
                <input
                    id="filterFrom"
                    type="date"
                    class="input input-bordered border border-[var(--color-border)] w-full"
                    x-model="dateFrom"
                    @change="filterRows()"
                >
                <label class="sr-only" for="filterTo">Tanggal akhir</label>
                <input
                    id="filterTo"
                    type="date"
                    class="input input-bordered border border-[var(--color-border)] w-full"
                    x-model="dateTo"
                    @change="filterRows()"
                >
            </div>

            <!-- Reset Button -->
            <button 
                type="button" 
                class="btn btn-secondary" 
                @click="resetFilters()"
                :disabled="!hasActiveFilters"
                :class="{ 'opacity-50 cursor-not-allowed': !hasActiveFilters }"
            >
                Reset
            </button>
        </div>
    </div>
    </x-slot:head>

    <div class="overflow-x-auto">
        <x-admin::table>
            <x-slot:head>
                <th>TANGGAL</th>
                <th>LOKASI</th>
                <th>PENGAWAS</th>
                <th>STATUS</th>
                <th>AKSI</th>
            </x-slot:head>
                <template x-for="row in filteredRows" :key="row.id">
                    <tr>
                        <td x-text="row.tanggal"></td>
                        <td x-text="row.lokasi"></td>
                        <td x-text="row.pengawas"></td>
                        <td>
                            <span class="badge" :class="row.badgeClass" x-text="row.status"></span>
                        </td>
                        <td>
                            <a :href="`{{ route($showRoute ?? 'admin.laporan.show', ':id') }}`.replace(':id', row.id)" class="text-[var(--color-primary)] hover:underline text-sm font-medium">Lihat</a>
                        </td>
                    </tr>
                </template>
                <tr x-show="filteredRows.length === 0">
                    <td colspan="5" class="text-center py-8 text-[var(--color-text-muted)]">
                        Tidak ada data yang cocok
                    </td>
                </tr>
            </x-admin::table>
    </div>

    <!-- Results Info -->
    <div class="mt-3 text-sm text-[var(--color-text-muted)]" x-show="filteredRows.length !== allRows.length">
        Menampilkan <span x-text="filteredRows.length"></span> dari <span x-text="allRows.length"></span> laporan
    </div>
</x-admin::panel>
</div>
@endsection
