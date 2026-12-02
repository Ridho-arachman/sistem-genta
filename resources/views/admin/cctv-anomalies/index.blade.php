@extends('admin.layouts.app', ['pageTitle' => 'Anomali CCTV'])

@section('page_content')
@php $prefix = strtok(Route::currentRouteName(), '.'); @endphp
<x-admin::page-heading eyebrow="Genta · Monitoring CCTV" title="Monitoring CCTV" subtitle="Status perangkat dan pratinjau feed kamera">
    <x-slot:actions>
        <a href="{{ route($prefix.'.cctvs.index') }}" class="btn btn-primary">
            <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-5 7-5"></path></svg>
            Kembali
        </a>
        @if (auth()->user()->isAdmin() || auth()->user()->isPimpinan())
        <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Export</span>
            </button>
            <ul class="dropdown-content z-[50] mt-2 w-52 rounded-box border border-[var(--color-border)] bg-base-100 py-2 shadow-lg">
                <li>
                    <a href="{{ route($prefix.'.cctv-anomalies.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-[var(--color-base-200)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span>Excel</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route($prefix.'.cctv-anomalies.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-[var(--color-base-200)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        <span>PDF</span>
                    </a>
                </li>
            </ul>
        </div>
        @endif
        @if (auth()->user()->isAdmin())
        <a href="{{ route($prefix.'.cctv-anomalies.create') }}" class="btn btn-primary">
            <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Buat Laporan
        </a>
        @endif
    </x-slot:actions>
</x-admin::page-heading>

<div x-data="anomalyFilter(@js($anomalies), @js($cctvs), @js($kabupatenKotas))">

    <x-admin::panel>

    <x-slot:head>
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
            <div class="flex flex-wrap items-center gap-4">
                <h2 class="text-lg font-semibold text-[var(--color-secondary)]">Laporan Anomali CCTV</h2>
                <span class="text-sm text-[var(--color-text-muted)]" x-text="filteredAnomalies.length + ' laporan'"></span>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" x-model="search" placeholder="Cari CCTV, dapur, atau deskripsi…" class="input input-bordered text-sm w-full sm:w-[240px]">
                <button type="button" @click="resetFilters" class="btn btn-secondary whitespace-nowrap">Reset</button>
            </div>
        </div>

        <form class="px-4 py-3 border-b border-[var(--color-border)] grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" @submit.prevent="resetPage">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Kabupaten / Kota</label>
                <select x-model="filter.kabupaten_kota" @change="resetPage" class="select select-bordered text-sm w-full">
                    <option value="">Semua Kabupaten/Kota</option>
                    <template x-for="kab in kabupatenOptions" :key="kab">
                        <option :value="kab" x-text="kab"></option>
                    </template>
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Kecamatan</label>
                <select x-model="filter.kecamatan" @change="resetPage" class="select select-bordered text-sm w-full" :disabled="!filter.kabupaten_kota" :class="{ 'opacity-50 cursor-not-allowed': !filter.kabupaten_kota }">
                    <option value="">Semua Kecamatan</option>
                    <template x-for="kec in kecamatanOptions" :key="kec">
                        <option :value="kec" x-text="kec"></option>
                    </template>
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Dapur</label>
                <select x-model="filter.dapur_id" @change="resetPage" class="select select-bordered text-sm w-full" :disabled="!filter.kecamatan" :class="{ 'opacity-50 cursor-not-allowed': !filter.kecamatan }">
                    <option value="">Semua Dapur</option>
                    <template x-for="dapur in dapurOptions" :key="dapur.id">
                        <option :value="dapur.id" x-text="dapur.nama + ' (' + dapur.wilayah + ')'"></option>
                    </template>
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Tanggal Mulai</label>
                <input type="date" x-model="filter.start_date" @change="resetPage" class="input input-bordered text-sm w-full">
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Tanggal Akhir</label>
                <input type="date" x-model="filter.end_date" @change="resetPage" class="input input-bordered text-sm w-full">
            </div>
        </form>
    </x-slot:head>

    <div class="px-4 py-4">
        <template x-if="filteredAnomalies.length > 0">
            <div class="overflow-x-auto">
                <x-admin::table>
                    <x-slot:head>
                        <th>Tanggal</th>
                        <th>CCTV</th>
                        <th>Dapur</th>
                        <th>Area/Kamera</th>
                        <th>Deskripsi</th>
                        <th>Dilaporkan</th>
                        <th>Aksi</th>
                    </x-slot:head>
                    <template x-for="a in paginatedAnomalies" :key="a.id">
                        <tr>
                            <td x-text="a.created_at"></td>
                            <td class="font-medium" x-text="a.cctv.display_name"></td>
                            <td x-text="a.cctv.dapur.nama"></td>
                            <td x-text="a.cctv.section + ' / Cam ' + a.cctv.camera_number"></td>
                            <td class="max-w-xs truncate" x-text="a.description"></td>
                            <td x-text="a.admin.name"></td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <a :href="prefix + '/cctv-anomalies/' + a.id" class="text-[var(--color-primary)] hover:underline text-sm">Detail</a>
                                </div>
                            </td>
                        </tr>
                    </template>
                </x-admin::table>
            </div>
            <div class="px-6 py-4 border-t border-[var(--color-border)] flex items-center justify-between gap-2">
                <span class="text-[11px] text-[var(--color-text-muted)]" x-text="rangeText"></span>
                <div class="flex items-center gap-1">
                    <button type="button" :disabled="page === 1" @click="page--"
                            class="px-2 py-1 border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                        Sebelumnya
                    </button>
                    <span class="text-[11px] text-[var(--color-text-muted)]" x-text="page + ' / ' + totalPages"></span>
                    <button type="button" :disabled="page >= totalPages" @click="page++"
                            class="px-2 py-1 border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                        Berikutnya
                    </button>
                </div>
            </div>
        </template>
        <template x-if="filteredAnomalies.length === 0">
            <x-admin::empty-state title="Belum Ada Laporan Anomali" message="Belum ada anomali CCTV yang cocok dengan filter">
                <x-slot:icon>
                    <svg class="w-16 h-16 mx-auto text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </x-slot:icon>
                @if (auth()->user()->isAdmin())
                <x-slot:action>
                    <a href="{{ route($prefix.'.cctv-anomalies.create') }}" class="btn btn-primary inline-block">Buat Laporan Pertama</a>
                </x-slot:action>
                @endif
            </x-admin::empty-state>
        </template>
    </div>

</x-admin::panel>

</div>
@endsection
