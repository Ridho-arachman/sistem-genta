@extends('admin.layouts.app', ['pageTitle' => 'Monitoring CCTV'])

@section('page_content')
@php $prefix = strtok(Route::currentRouteName(), '.'); @endphp
<x-admin::page-heading eyebrow="Genta · Monitoring CCTV" title="Monitoring CCTV" subtitle="Status perangkat dan pratinjau feed kamera">
    <x-slot:actions>
        @php $exportPrefix = auth()->user()->isAdmin() ? 'admin' : (auth()->user()->isPimpinan() ? 'pimpinan' : null); @endphp
        @if ($exportPrefix)
            <a href="{{ route($exportPrefix.'.cctvs.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="btn {{ auth()->user()->isPimpinan() ? 'btn-primary' : 'btn-secondary' }}">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Excel</span>
            </a>
            <a href="{{ route($exportPrefix.'.cctvs.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="btn btn-secondary">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                <span>PDF</span>
            </a>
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

<x-admin::panel>
    <x-slot:head>
        <div class="flex flex-wrap items-end gap-4">
            <h2 class="text-lg font-semibold text-[var(--color-secondary)]">Daftar Monitor Kamera</h2>
            <span class="text-sm text-[var(--color-text-muted)]">{{ $cctvs->total() }} kamera terdaftar</span>
        </div>
    </x-slot:head>

    <!-- Filter Lokasi (disembunyikan untuk kepala dapur: hanya memantau satu dapur) -->
    @if (! auth()->user()->isKepalaDapur())
    <form method="GET" action="{{ route($prefix.'.cctvs.index') }}" class="px-4 py-3 border-b border-[var(--color-border)] grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Provinsi</label>
            <select name="provinsi" id="provinsiFilter" class="select select-bordered text-sm w-full" disabled>
                <option value="Banten" {{ request('provinsi') === 'Banten' ? 'selected' : '' }}>Banten</option>
            </select>
        </div>
        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Kabupaten / Kota</label>
            <select name="kabupaten_kota" id="kabupatenKotaFilter" class="select select-bordered text-sm w-full" @change="$event.target.form.submit()">
                <option value="">Semua Kabupaten/Kota</option>
                @foreach ($kabupatenKotas as $value => $label)
                    <option value="{{ $value }}" {{ request('kabupaten_kota') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Kecamatan</label>
            <select name="kecamatan" id="kecamatanFilter" class="select select-bordered text-sm w-full" @change="$event.target.form.submit()">
                <option value="">Semua Kecamatan</option>
                @foreach ($kecamatans as $value => $label)
                    <option value="{{ $value }}" {{ request('kecamatan') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Dapur</label>
            <div class="relative" x-data="dapurAutocomplete(@js($filteredDapurs->map(fn ($d) => ['id' => $d->id, 'label' => $d->nama, 'wilayah' => ($d->kecamatan ?: '') . ', ' . $d->kabupaten_kota])->values()->all()), @js(request('dapur_id')))">
                <input type="text"
                       id="dapur_search"
                       x-model="searchQuery"
                       @focus="showDropdown = true"
                       @keydown.down.prevent="focusFirstOption()"
                       @keydown.up.prevent="focusLastOption()"
                       @keydown.enter.prevent="selectHighlighted()"
                       @keydown.escape="showDropdown = false"
                       placeholder="Cari nama dapur..."
                       class="input input-bordered w-full text-sm"
                       autocomplete="off"
                       role="combobox"
                       :aria-expanded="showDropdown"
                       aria-controls="dapur_options"
                       aria-label="Dapur">
                <input type="hidden" id="dapur_id" name="dapur_id" x-bind:value="selectedId">

                <div x-show="showDropdown && filteredDapurs.length > 0"
                     id="dapur_options"
                     role="listbox"
                     class="absolute z-10 mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-[var(--color-border)] bg-white shadow-lg"
                     x-transition
                     @click.outside="showDropdown = false">
                    <template x-for="(dapur, index) in filteredDapurs" :key="dapur.id">
                        <button type="button"
                                role="option"
                                :aria-selected="highlightedIndex === index"
                                @click="selectDapur(dapur)"
                                @mouseover="highlightedIndex = index"
                                :class="['flex w-full items-center gap-3 px-4 py-2 text-left hover:bg-[var(--color-primary)]/10', highlightedIndex === index ? 'bg-[var(--color-primary)]/10 text-[var(--color-primary)]' : '']">
                            <span class="font-medium" x-text="dapur.label"></span>
                            <span class="ml-auto text-xs text-[var(--color-text-muted)]" x-text="dapur.wilayah"></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>
        <div class="flex flex-col gap-1.5">
            <a href="{{ route($prefix.'.cctvs.index') }}" class="btn btn-secondary whitespace-nowrap w-full">Reset</a>
        </div>
    </form>
    @endif

    @if ($cctvs->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 min-w-0">
            @foreach ($cctvs as $cctv)
            <div class="card overflow-hidden min-w-0 w-full min-h-[400px]" x-data="cctvPlayer(@js($cctv->stream_url), true, @js($cctv->status), @js($cctv->web_rtc_url))">
                <div class="p-3 flex items-center justify-between">
                    <span class="bg-black/70 text-white text-xs font-mono px-2 py-1 rounded shrink-0">
                        CAM-{{ str_pad($cctv->camera_number ?? 1, 2, '0', STR_PAD_LEFT) }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-tightest whitespace-nowrap"
                        :class="status === 'online' ? 'bg-green-50 text-green-700' : (status === 'offline' ? 'bg-red-50 text-red-700' : 'bg-yellow-50 text-yellow-700')"
                        x-text="status.charAt(0).toUpperCase() + status.slice(1)">{{ ucfirst($cctv->status) }}</span>
                </div>
                <div class="aspect-video bg-black relative pb-2">
                    @if ($cctv->stream_url)
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <video class="absolute inset-0 w-full h-full object-cover" controls autoplay muted playsinline crossorigin="anonymous" preload="none"></video>
                            <div class="absolute inset-0 z-10 flex-col items-center justify-center bg-black/80" id="video-error-{{ $cctv->id }}" x-show="error" x-cloak>
                                <svg class="w-16 h-16 mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                <p class="text-xs text-white text-center">Feed tidak tersedia</p>
                                <p class="text-[10px] text-white/40">Gagal memuat stream</p>
                            </div>
                        </div>
                    @else
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-white">
                            <svg class="w-16 h-16 mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                            <p class="text-sm">Feed belum terhubung</p>
                            <p class="text-[10px] text-white/40">
                                @if ($cctv->status === 'online')
                                    Stream belum dikonfigurasi
                                @elseif ($cctv->last_checked_at)
                                    Terakhir dicek {{ $cctv->last_checked_at->diffForHumans() }}
                                @else
                                    Belum pernah dicek
                                @endif
                            </p>
                        </div>
                    @endif
                </div>
                <div class="p-3 bg-[var(--color-surface)]">
                    <div class="font-semibold text-[var(--color-secondary)]">{{ $cctv->nama }}</div>
                    <div class="text-xs text-[var(--color-text-muted)]">{{ $cctv->dapur->nama }}</div>
                    <div class="text-xs text-[var(--color-text-muted)] mt-1">{{ $cctv->section ?? '-' }}</div>
                </div>
                <div class="p-3 flex items-center justify-between gap-2">
                    <a href="{{ route($prefix.'.cctvs.show', $cctv) }}" class="@if(auth()->user()->isAdmin()) btn btn-sm btn-outline @else text-[var(--color-primary)] hover:underline text-sm font-medium @endif">Lihat detail</a>
                    @if (auth()->user()->isAdmin())
                    <a href="{{ route($prefix.'.cctv-anomalies.create') }}?cctv_id={{ $cctv->id }}" class="btn btn-sm btn-error gap-1">
                        <span>!</span>
                        <span>Laporkan anomali</span>
                    </a>
                    <button type="button"
                            x-on:click="$dispatch('open-delete-modal', { url: '{{ route('admin.cctvs.destroy', $cctv) }}', name: @js($cctv->nama) })"
                            class="w-8 h-8 grid place-items-center rounded-lg bg-[#FEF2F2] text-[#EF4444] hover:bg-[#EF4444] hover:text-white transition-colors ml-1"
                            title="Arsipkan CCTV">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    @else
        <x-admin::empty-state title="Belum Ada CCTV" message="Mulai dengan menambahkan CCTV pertama">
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
    @endif

    <div class="px-4 py-4 border-t border-[var(--color-border)]">
        {{ $cctvs->links() }}
    </div>
</x-admin::panel>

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

