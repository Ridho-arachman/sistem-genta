@extends('pimpinan.layouts.app', ['pageTitle' => 'Data Dapur'])

@section('page_content')
@php $wilayahFilterAktif = request()->filled('kabupaten_kota') || request()->filled('kecamatan'); @endphp
<x-ui::page-heading eyebrow="Genta · Admin Panel" title="Data Dapur" subtitle="Kelola dapur pangan dan geofence absensi">
    <x-slot:actions>
        <div class="dropdown dropdown-end">
            <button class="btn btn-primary dropdown-toggle">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Export</span>
            </button>
            <ul class="dropdown-content z-[50] mt-2 w-full max-w-[calc(100vw-1rem)] rounded-box border border-border bg-base-100 py-2 shadow-lg">
                <li>
                    <a href="{{ route('pimpinan.dapurs.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-base-200">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span>Excel</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pimpinan.dapurs.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-base-200">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        <span>PDF</span>
                    </a>
                </li>
            </ul>
        </div>
    </x-slot:actions>
</x-ui::page-heading>

@php $prefix = strtok(Route::currentRouteName(), '.'); @endphp
<div x-data="dapurList(@js($allKecamatanMap ?? []), @js($dapurData ?? []), @js(route($prefix.'.dapurs.show', ':id')))">
<x-ui::panel>
    <x-slot:head>
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
            <div class="flex flex-wrap items-center gap-4">
                <h2 class="text-lg font-semibold text-secondary">Daftar Dapur</h2>
                <span class="text-sm text-text-muted">{{ $dapurs->total() }} dapur terdaftar</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="relative w-full sm:w-[240px]">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" id="dapurSearch" placeholder="Cari nama dapur, wilayah, atau pengawas…"
                           class="w-full pl-10 pr-4 py-2 bg-surface border border-border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                           x-model="searchQuery"
                           @input="filterDapurs()">
                </div>
                @if ($wilayahFilterAktif)
                <a href="{{ url()->current() }}" class="btn btn-secondary whitespace-nowrap">Hapus filter</a>
                @endif
                <button type="button" @click="resetFilters" class="btn btn-secondary whitespace-nowrap">Reset</button>
            </div>
        </div>
    </x-slot:head>

    @if ($dapurs->count() > 0 || $wilayahFilterAktif)
        <div id="dapurList" class="space-y-3">
            <template x-for="dapur in filteredDapurs" :key="dapur.id">
                <article class="relative group bg-white focus-within:outline-2 focus-within:outline-primary focus-within:outline-offset-2 bg-white border border-border rounded-2xl p-[18px] hover:border-primary/50 hover:shadow-md transition-all duration-200 cursor-pointer flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"
                         @click="goToDetail(dapur.id)">
                    <div class="flex-1 min-w-0">
                        <h3 class="text-[13px] font-extrabold text-secondary truncate" x-text="dapur.nama"></h3>
                        <div class="text-[11px] text-text-muted mt-[5px] truncate" x-text="dapur.wilayahPengawas"></div>
                        <div class="w-full bg-surface rounded-full h-[5px] mt-[11px] overflow-hidden" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="dapur.progress">
                            <div class="bg-primary h-full rounded-full transition-[width] duration-300" :style="`width: ${dapur.progress}%`"></div>
                        </div>
                        <div class="flex justify-between text-[10px] text-text-muted mt-[7px]">
                            <span x-text="dapur.cctvs_count_online + '/' + dapur.cctvs_count_total + ' kamera online'"></span>
                            <span class="font-medium text-secondary" x-text="dapur.progress + '%'"></span>
                        </div>
                    </div>
                    <div class="flex-shrink-0 sm:ml-4">
                        <span class="badge" :class="{ 'badge-success': dapur.statusClass === 'ok', 'badge-warning': dapur.statusClass === 'warn', 'badge-error': dapur.statusClass === 'off' }" x-text="dapur.status"></span>
                    </div>
                </article>
            </template>

            <template x-if="filteredDapurs.length === 0">
                <div class="p-12 text-center">
                    <svg class="w-12 h-12 mx-auto text-text-muted mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <h3 class="text-lg font-semibold text-secondary mb-1">Tidak ada dapur yang cocok</h3>
                    <p class="text-text-muted">Coba ubah kata kunci pencarian atau filter wilayah</p>
                </div>
            </template>
        </div>

        <!-- Pagination -->
        <div class="px-4 py-4 border-t border-border" x-show="filteredDapurs.length > 0">
            <x-ui::pagination :paginator="$dapurs->withQueryString()" label="dapur" />
        </div>

    @else
        <x-ui::empty-state title="Belum Ada Dapur Ditugaskan" message="Hubungi admin untuk ditetapkan ke dapur.">
            <x-slot:icon>
                <div class="w-16 h-16 mx-auto rounded-full bg-surface flex items-center justify-center mb-4">
                    <svg class="w-8 h-8 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                </div>
            </x-slot:icon>
        </x-ui::empty-state>
    @endif
</x-ui::panel>
</div>
@endsection
