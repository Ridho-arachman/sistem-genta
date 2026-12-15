@extends('admin.layouts.app', ['pageTitle' => 'Laporan Pengawasan'])

@section('page_content')
@php $exportRoute = $exportRoute ?? 'admin.laporan.export'; @endphp
<x-admin::page-heading title="Laporan Pengawasan" subtitle="Rekap inspeksi dan tindak lanjut">
    <x-slot:actions>
        <div class="dropdown dropdown-end">
            <button class="btn {{ auth()->user()->isPimpinan() ? 'btn-primary' : 'btn-secondary' }} dropdown-toggle">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Export</span>
            </button>
            <ul class="dropdown-content z-[50] mt-2 w-full max-w-[calc(100vw-1rem)] rounded-box border border-[var(--color-border)] bg-base-100 py-2 shadow-lg">
                <li>
                    <a href="{{ route($exportRoute, array_merge(request()->except('page'), ['format' => 'xlsx'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-[var(--color-base-200)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span>Excel</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route($exportRoute, array_merge(request()->except('page'), ['format' => 'pdf'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-[var(--color-base-200)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 002 2v14a2 2 0 002 2z"></path></svg>
                        <span>PDF</span>
                    </a>
                </li>
            </ul>
        </div>
    </x-slot:actions>
</x-admin::page-heading>

<div x-data="{
    kecMap: @js($allKecamatanMap ?? []),
    kab: @js(request('kabupaten_kota', '')),
    kec: @js(request('kecamatan', '')),
    get kecOptions() { return this.kab ? (this.kecMap[this.kab] || []) : []; }
}">
<x-admin::panel>
    <x-slot:head>
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
            <div class="flex flex-wrap items-center gap-4">
                <h2 class="text-lg font-semibold text-[var(--color-secondary)]">Daftar Laporan</h2>
                <span class="text-sm text-[var(--color-text-muted)]">{{ $laporans->total() }} laporan terdaftar</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="relative w-full sm:w-[240px]">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" name="search" value="{{ request('search') }}" form="filterForm" placeholder="Cari lokasi, pengawas…"
                           class="w-full pl-10 pr-4 py-2 bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)] focus:border-transparent"
                           @input.debounce.400ms="$refs.filterForm.submit()">
                </div>
                <a href="{{ route($indexRoute) }}" class="btn btn-secondary whitespace-nowrap">Reset</a>
            </div>
        </div>
    </x-slot:head>

    {{-- Filter Form (server-side, GET, auto-submit on change) --}}
    <form novalidate id="filterForm" x-ref="filterForm" method="GET" action="{{ route($indexRoute) }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end mb-4 pb-4 border-b border-[var(--color-border)]">
        {{-- Wilayah Filter (admin only) --}}
        @if (auth()->user()->isAdmin())
        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Provinsi</label>
            <div class="relative">
                <input type="text" value="{{ config('banten.provinsi') }}" class="input input-bordered w-full" readonly>
                <input type="hidden" name="provinsi" value="{{ config('banten.provinsi') }}">
            </div>
        </div>

        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Kabupaten / Kota</label>
            <select name="kabupaten_kota" x-model="kab"
                   class="select select-bordered w-full"
                   @change="kec = ''; $nextTick(() => $refs.filterForm.submit())">
                <option value="">-- Semua Kabupaten/Kota --</option>
                @foreach ($filterOptions['kabupaten_kota'] as $kab)
                    <option value="{{ $kab }}" {{ request('kabupaten_kota') == $kab ? 'selected' : '' }}>{{ $kab }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Kecamatan</label>
            <select name="kecamatan" x-model="kec"
                   class="select select-bordered w-full"
                   @change="$refs.filterForm.submit()">
                <option value="">-- Semua Kecamatan --</option>
                <template x-for="k in kecOptions" :key="k">
                    <option :value="k" x-text="k"></option>
                </template>
            </select>
        </div>
        @endif

        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Status</label>
            <select name="status" class="select select-bordered w-full"
                    @change="$refs.filterForm.submit()">
                <option value="">-- Semua Status --</option>
                <option value="diperiksa" {{ request('status') == 'diperiksa' ? 'selected' : '' }}>Diperiksa</option>
                <option value="temuan" {{ request('status') == 'temuan' ? 'selected' : '' }}>Temuan</option>
                <option value="tindak lanjut" {{ request('status') == 'tindak lanjut' ? 'selected' : '' }}>Tindak Lanjut</option>
                <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>Selesai</option>
            </select>
        </div>

        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Tanggal Mulai</label>
            <input type="date" name="start_date" value="{{ request('start_date') }}"
                   class="input input-bordered w-full text-sm"
                   @change="$refs.filterForm.submit()">
        </div>

        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Tanggal Akhir</label>
            <input type="date" name="end_date" value="{{ request('end_date') }}"
                   class="input input-bordered w-full text-sm"
                   @change="$refs.filterForm.submit()">
        </div>
    </form>

    {{-- Laporan Table --}}
    <div class="overflow-x-auto">
        <x-admin::table>
            <x-slot:head>
                <th>TANGGAL</th>
                <th>LOKASI</th>
                <th>PENGAWAS</th>
                <th>STATUS</th>
                <th>AKSI</th>
            </x-slot:head>
            @if ($laporans->isNotEmpty())
                @foreach ($laporanRows as $row)
                    <tr class="hover:bg-[var(--color-surface)]/50 transition-colors cursor-pointer" @click="window.location.href = @js(route($showRoute, $row['id']))">
                        <td>{{ $row['tanggal'] }}</td>
                        <td>{{ $row['lokasi'] }}</td>
                        <td>{{ $row['pengawas'] }}</td>
                        <td>
                            <span class="badge {{ $row['badgeClass'] }}">{{ $row['status'] }}</span>
                        </td>
                        <td>
                            <a href="{{ route($showRoute, $row['id']) }}" class="text-[var(--color-primary)] text-sm font-medium underline">Lihat</a>
                        </td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="5" class="text-center py-8 text-[var(--color-text-muted)]">Tidak ada data yang cocok</td>
                </tr>
            @endif
        </x-admin::table>
    </div>

    {{-- Pagination --}}
    <x-admin::pagination :paginator="$laporans" label="laporan" />
</x-admin::panel>
</div>
@endsection
