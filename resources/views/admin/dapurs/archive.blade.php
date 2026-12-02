@extends('admin.layouts.app', ['pageTitle' => 'Arsip Dapur'])

@section('page_content')
<x-admin::page-heading title="Arsip Dapur (Soft Deleted)" subtitle="Kelola dapur yang telah dihapus — bisa dipulihkan" title-class="text-2xl font-extrabold text-[var(--color-secondary)]">
    <x-slot:actions>
        <a href="{{ route('admin.dapurs.index') }}"
           class="btn btn-secondary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            <span>Kembali ke Data Dapur</span>
        </a>
    </x-slot:actions>
</x-admin::page-heading>

<div x-data="dapurList(@js($allKecamatanMap ?? []), @js($dapurData ?? []))">
    <x-admin::panel class="mb-6" title="Filter & Pencarian" icon="search" :divider="false">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
            @if ($dapurs->total() > 0)
                <h2 class="text-sm font-bold text-[var(--color-secondary)]">{{ $dapurs->total() }} dapur diarsipkan</h2>
            @else
                <h2 class="text-sm font-bold text-[var(--color-secondary)]">Belum ada dapur diarsipkan</h2>
            @endif
            <div class="flex items-center gap-2">
                <div class="relative w-full sm:w-[240px]">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" id="dapurSearch" placeholder="Cari nama atau alamat dapur…"
                           class="w-full pl-10 pr-4 py-2 bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)] focus:border-transparent"
                           x-model="searchQuery"
                           @input="filterDapurs()">
                </div>
                <button type="button" @click="resetFilters" class="btn btn-secondary whitespace-nowrap">Reset</button>
            </div>
        </div>

        {{-- Filter Wilayah (hanya admin: halaman ini admin-only) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4 pb-4 border-b border-[var(--color-border)]">
            <div class="flex flex-col gap-1.5">
                <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]">Provinsi</label>
                <select disabled class="select select-bordered text-sm text-[var(--color-text-muted)]">
                    <option value="{{ config('banten.provinsi') }}">{{ config('banten.provinsi') }}</option>
                </select>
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
    </x-admin::panel>

    <x-admin::panel class="overflow-hidden mb-6" flush>
        @if ($dapurs->count() > 0)
            <div class="overflow-visible">
                <x-admin::table>
                    <x-slot:head>
                        <th class="min-w-[180px] max-w-[300px]">NAMA</th>
                        <th class="min-w-[160px] hidden lg:table-cell line-clamp-2 text-[13px]">ALAMAT</th>
                        <th class="min-w-[120px] text-center">WILAYAH</th>
                        <th class="min-w-[120px]">DIHAPUS PADA</th>
                        <th class="min-w-[100px] text-center">AKSI</th>
                    </x-slot:head>
                    <template x-for="dapur in filteredDapurs" :key="dapur.id">
                        <tr>
                            <td class="min-w-0 max-w-[300px]">
                                <div class="min-w-0">
                                    <span class="font-semibold text-[var(--color-secondary)] truncate line-clamp-1 min-w-0 block" x-text="dapur.nama"></span>
                                </div>
                            </td>
                            <td class="min-w-0 hidden lg:table-cell line-clamp-2 text-[13px] text-[var(--color-text)]" x-text="dapur.alamat || '-'"></td>
                            <td class="min-w-[120px] text-center text-[11px] text-[var(--color-text-muted)] font-medium" x-text="dapur.wilayahPengawas"></td>
                            <td class="min-w-0 text-[13px] text-[var(--color-text-muted)]" x-text="dapur.deletedAt"></td>
                            <td class="min-w-0 text-center">
                                <div class="inline-flex gap-2 justify-center">
                                    {{-- Restore Button --}}
                                    <button type="button"
                                            x-on:click="$dispatch('open-restore-modal', { url: dapur.restoreUrl, name: dapur.nama })"
                                            class="w-9 h-9 grid place-items-center rounded-lg bg-[#22C55E15] text-[#166534] hover:bg-[#22C55E] hover:text-white transition-colors"
                                            title="Pulihkan" :aria-label="'Pulihkan dapur ' + dapur.nama">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </x-admin::table>
            </div>

            <template x-if="filteredDapurs.length === 0">
                <div class="p-12 text-center">
                    <svg class="w-12 h-12 mx-auto text-[var(--color-text-muted)] mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <h3 class="text-lg font-semibold text-[var(--color-secondary)] mb-1">Tidak ada dapur yang cocok</h3>
                    <p class="text-[var(--color-text-muted)]">Coba ubah kata kunci pencarian atau filter wilayah</p>
                </div>
            </template>

            <div class="px-4 py-4 border-t border-[var(--color-border)]" x-show="filteredDapurs.length > 0">
                {{ $dapurs->links() }}
            </div>
        @else
            <x-admin::empty-state title="Arsip Dapur Kosong" message="Tidak ada dapur yang dihapus">
                <x-slot:icon>
                    <svg class="w-16 h-16 mx-auto text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </x-slot:icon>
            </x-admin::empty-state>
        @endif
    </x-admin::panel>
</div>

<!-- Alpine Restore Modal -->
<x-admin::confirm-modal event="open-restore-modal" title="Pulihkan Dapur" confirm-label="Pulihkan" confirm-class="btn btn-success" method="POST" icon-wrapper-class="w-10 h-10 rounded-full bg-green-100 grid place-items-center" overlay-leave-start="opacity-100 scale-100" overlay-leave-end="opacity-0 scale-95">
    <x-slot:icon>
        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
    </x-slot:icon>
    <x-slot:description>
        Dapur <span x-text="name" class="font-semibold"></span> akan dipulihkan dan muncul kembali di Data Dapur.
    </x-slot:description>
</x-admin::confirm-modal>

@endsection
