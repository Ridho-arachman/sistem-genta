@extends('admin.layouts.app', ['pageTitle' => 'Monitoring CCTV'])

@section('page_content')
@php $prefix = strtok(Route::currentRouteName(), '.'); $cctvBase = url($prefix . '/cctvs'); @endphp
<x-admin::page-heading eyebrow="Genta · Monitoring CCTV" title="Monitoring CCTV" subtitle="Status perangkat dan pratinjau feed kamera">
    <x-slot:actions>
        @php $exportPrefix = auth()->user()->isAdmin() ? 'admin' : (auth()->user()->isPimpinan() ? 'pimpinan' : null); @endphp
        @if ($exportPrefix)
        <div class="dropdown">
            <button class="btn {{ auth()->user()->isPimpinan() ? 'btn-primary' : 'btn-secondary' }} dropdown-toggle">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Export</span>
            </button>
            <ul class="dropdown-content z-[50] mt-2 w-52 rounded-box border border-[var(--color-border)] bg-base-100 py-2 shadow-lg">
                <li>
                    <a href="{{ route($exportPrefix.'.cctvs.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-[var(--color-base-200)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span>Excel</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route($exportPrefix.'.cctvs.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-[var(--color-base-200)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 002 2v14a2 2 0 002 2z"></path></svg>
                        <span>PDF</span>
                    </a>
                </li>
            </ul>
        </div>
        @endif
        @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.cctvs.create') }}" class="btn btn-primary">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Tambah CCTV</span>
            </a>
            <a href="{{ route('admin.cctv-anomalies.index') }}" class="btn btn-primary">
                <span>!</span>
                <span>Laporan Anomali</span>
            </a>
            <a href="{{ route('admin.cctvs.archive') }}"
               class="btn btn-secondary">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                <span>Arsip CCTV</span>
            </a>
        @endif
    </x-slot:actions>
</x-admin::page-heading>

<div x-data="cctvFilter(@js($cctvs), @js($kabupatenKotas), @js($kecamatans), '{{ $cctvBase }}', {{ auth()->user()->isAdmin() ? true : false }})">
    <x-admin::panel>

    <x-slot:head>
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
            <div class="flex flex-wrap items-center gap-4">
                <h2 class="text-lg font-semibold text-[var(--color-secondary)]">Daftar Monitor Kamera</h2>
                <span class="text-sm text-[var(--color-text-muted)]">{{ $cctvs->count() }} kamera terdaftar</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="relative w-full sm:w-[240px]">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" id="cctvSearch" placeholder="Cari nama kamera, dapur, atau stream key…"
                           class="w-full pl-10 pr-4 py-2 bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)] focus:border-transparent"
                           x-model="search"
                           @input="resetPage">
                </div>
                <button type="button" @click="resetFilters" class="btn btn-secondary whitespace-nowrap">Reset</button>
            </div>
        </div>

        {{-- Filter Wilayah (hanya admin: controller hanya memfilter untuk admin) --}}
        @if (! auth()->user()->isKepalaDapur())
        <form class="px-4 py-3 border-b border-[var(--color-border)] grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4" @submit.prevent="resetPage">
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
                <select x-model="filter.dapur_id" @change="resetPage" class="select select-bordered text-sm w-full mt-1">
                    <option value="">Semua Dapur</option>
                    <template x-for="dapur in paginatedDapurOptions" :key="dapur.id">
                        <option :value="dapur.id" x-text="dapur.nama + ' (' + dapur.wilayah + ')'"></option>
                    </template>
                </select>
                <div class="flex items-center justify-between gap-2 mt-1" x-show="totalDapurPages > 1">
                    <button type="button" @click="prevDapurPage" :disabled="dapurPage === 1"
                            class="px-2 py-1 text-xs border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                        Sebelumnya
                    </button>
                    <span class="text-xs text-[var(--color-text-muted)]" x-text="dapurPage + ' / ' + totalDapurPages"></span>
                    <button type="button" @click="nextDapurPage" :disabled="dapurPage >= totalDapurPages"
                            class="px-2 py-1 text-xs border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                        Berikutnya
                    </button>
                </div>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase" for="statusFilter">Status</label>
                <select x-model="filter.status" @change="resetPage" class="select select-bordered text-sm w-full">
                    <option value="">Semua Status</option>
                    <option value="online">Online</option>
                    <option value="offline">Offline</option>
                    <option value="maintenance">Maintenance</option>
                </select>
            </div>
        </form>
        @endif
    </x-slot:head>

    <div class="px-4 py-4">
        <template x-if="filteredCctvs.length > 0">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 min-w-0">
                <template x-for="cctv in paginatedCctvs" :key="cctv.id">
                    <div class="card overflow-hidden min-w-0 w-full min-h-[400px]" x-data="cctvPlayer(cctv.stream_url ?? '', true, cctv.status, cctv.web_rtc_url ?? '')">
                        <div class="p-3 flex items-center justify-between">
                            <span class="bg-black/70 text-white text-xs font-mono px-2 py-1 rounded shrink-0" x-text="'CAM-' + String(cctv.camera_number ?? 1).padStart(2, '0')"></span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-tightest whitespace-nowrap"
                                :class="cctv.status === 'online' ? 'bg-green-50 text-green-700' : (cctv.status === 'offline' ? 'bg-red-50 text-red-700' : 'bg-yellow-50 text-yellow-700')"
                                x-text="cctv.status.charAt(0).toUpperCase() + cctv.status.slice(1)"></span>
                        </div>
                        <div class="aspect-video bg-black relative pb-2" x-show="cctv.stream_url">
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <video class="absolute inset-0 w-full h-full object-cover" controls autoplay muted playsinline crossorigin="anonymous" preload="none"></video>
                                <div class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-black/80" :id="'video-error-' + cctv.id" x-show="error" x-cloak>
                                    <svg class="w-16 h-16 mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    <p class="text-xs text-white text-center">Feed tidak tersedia</p>
                                    <p class="text-[10px] text-white/40">Gagal memuat stream</p>
                                </div>
                            </div>
                        </div>
                        <div class="aspect-video bg-black relative" x-show="!cctv.stream_url">
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-center text-white px-6">
                                <svg class="w-10 h-10 mb-1 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                <div class="relative">
                                    <p class="text-sm">Feed belum terhubung</p>
                                    <p class="text-[10px] text-white/40 mt-2" x-text="cctv.status === 'online' ? 'Stream belum dikonfigurasi' : (cctv.last_checked_at ? 'Terakhir dicek ' + new Date(cctv.last_checked_at).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : 'Belum pernah dicek')"></p>
                                </div>
                            </div>
                        </div>
                        <div class="p-3 bg-[var(--color-surface)]">
                            <div class="font-semibold text-[var(--color-secondary)]" x-text="cctv.nama"></div>
                            <div class="text-xs text-[var(--color-text-muted)]" x-text="cctv.dapur?.nama || '-'"></div>
                            <div class="text-xs text-[var(--color-text-muted)] mt-1" x-text="cctv.section != null ? cctv.section : '-'"></div>
                        </div>
                        <div class="p-3 flex items-center justify-between gap-2">
                            <template x-if="isAdmin">
                                <div class="flex items-center gap-1">
                                    <a :href="prefix + '/' + cctv.id" class="btn btn-sm btn-outline">Lihat detail</a>
                                    <a :href="'{{ url($prefix . '/cctv-anomalies/create') }}' + '?cctv_id=' + cctv.id" class="btn btn-sm btn-error gap-1">
                                        <span>!</span>
                                        <span>Laporkan anomali</span>
                                    </a>
                                    <button type="button"
                                            @click="$dispatch('open-delete-modal', { url: prefix + '/' + cctv.id, name: cctv.nama })"
                                            class="w-8 h-8 grid place-items-center rounded-lg bg-[#FEF2F2] text-[#EF4444] hover:bg-[#EF4444] hover:text-white transition-colors ml-1"
                                            title="Arsipkan CCTV">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1-1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </template>
        <template x-if="filteredCctvs.length === 0">
            <x-admin::empty-state title="Belum Ada CCTV" message="Coba ubah kata kunci pencarian atau filter lokasi">
                <x-slot:icon>
                    <div class="w-16 h-16 mx-auto rounded-full bg-[var(--color-surface)] flex items-center justify-center mb-4">
                        <svg class="w-8 h-8 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    </div>
                </x-slot:icon>
                @if (auth()->user()->isAdmin())
                <x-slot:action>
                    <a href="{{ route('admin.cctvs.create') }}" class="btn btn-primary inline-flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Tambah CCTV
                    </a>
                </x-slot:action>
                @endif
            </x-admin::empty-state>
        </template>
    </div>

    <template x-if="filteredCctvs.length > 0">
        <div class="px-4 py-4 border-t border-[var(--color-border)] flex items-center justify-between gap-2">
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
</x-admin::panel>
</div>

<!-- Alpine Delete Modal -->
<x-admin::confirm-modal event="open-delete-modal" title="Arsipkan CCTV" confirm-label="Arsipkan" confirm-class="btn btn-primary" method="DELETE">
    <x-slot:icon>
        <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
    </x-slot:icon>
    <x-slot:description>
        Kamera <span x-text="name" class="font-semibold"></span> akan dipindahkan ke arsip. Stream MediaMTX akan tetap tersimpan untuk dipulihkan jika diperlukan.
    </x-slot:description>
</x-admin::confirm-modal>
@endsection

