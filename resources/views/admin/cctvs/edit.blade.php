@extends('admin.layouts.app', ['pageTitle' => 'Edit CCTV: ' . $cctv->nama])

@section('page_content')

    <x-admin::page-heading title="Edit CCTV: {{ $cctv->nama }}" subtitle="Perbarui data kamera CCTV" />

    <form novalidate method="POST" action="{{ route('admin.cctvs.update', $cctv) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <x-admin::panel title="Data Kamera" icon="camera">

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="flex flex-col gap-1.5 lg:col-span-2">
                    <div x-data="cctvDapurSelect(@js($dapurs), @js($kabupatenKota), @js(old('dapur_id', $cctv->dapur_id)))">
                        <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]" for="cctvDapurKabupaten">Dapur <span class="text-xs text-[var(--color-primary)]">*</span></label>

                        <div class="flex flex-col gap-1.5">
                            <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]" for="cctvDapurKabupaten">Kabupaten / Kota <span class="text-xs text-[var(--color-primary)]">*</span></label>
                            <select id="cctvDapurKabupaten" x-model="selectedKabupaten" @change="handleKabupatenChange"
                                    class="select select-bordered text-sm w-full">
                                <option value="">-- Pilih Kabupaten/Kota --</option>
                                <template x-for="kab in kabupatenOptions" :key="kab">
                                    <option :value="kab" x-text="kab"></option>
                                </template>
                            </select>
                            <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]" for="cctvDapurKecamatan">Kecamatan</label>
                            <select id="cctvDapurKecamatan" x-model="selectedKecamatan" @change="resetPage()"
                                    class="select select-bordered text-sm w-full">
                                <option value="">-- Semua Kecamatan --</option>
                                <template x-for="kec in kecamatanOptions" :key="kec">
                                    <option :value="kec" x-text="kec"></option>
                                </template>
                            </select>
                        </div>

                        <!-- Search input -->
                        <div class="relative mt-2 mb-2">
                            <input type="text"
                                   x-model="searchQuery"
                                   placeholder="Cari dapur..."
                                   class="input input-bordered pl-3"
                                   autocomplete="off">
                        </div>

                        <!-- Selected chip -->
                        <div x-show="selectedDapurId && isSelected(selectedDapurId)" class="mt-2 flex flex-wrap gap-2" x-transition>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-sm font-medium bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                                <span x-text="getDapurName(selectedDapurId)"></span>
                                <button type="button" @click="removeDapur" class="hover:text-[var(--color-primary)]/70 focus:outline-none" aria-label="Hapus">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                            </span>
                        </div>

                        <!-- Dapur list (card-based) + pagination -->
                        <div class="mt-2 max-h-60 overflow-y-auto border border-[var(--color-border)] rounded-lg bg-white">
                            <template x-for="dapur in paginatedDapurs" :key="dapur.id">
                                <label class="group relative block cursor-pointer">
                                    <input type="radio"
                                           name="cctv_dapur_id"
                                           :value="dapur.id"
                                           :checked="isSelected(dapur.id)"
                                           @change="selectDapur(dapur.id)"
                                           class="sr-only peer">
                                    <div class="p-4 border-b border-[var(--color-border)] last:border-0 hover:bg-[var(--color-surface)]/50 transition-colors peer-checked:border-[var(--color-primary)] peer-checked:bg-[var(--color-primary)]/5">
                                        <div class="flex items-center justify-between">
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-2 mb-1">
                                                    <h3 class="text-sm font-semibold text-[var(--color-secondary)] line-clamp-2" x-text="dapur.nama"></h3>
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-[var(--color-primary)]/10 text-[var(--color-primary)]">Dapur</span>
                                                </div>
                                                <p class="text-xs text-[var(--color-text-muted)] truncate" x-text="getDapurWilayah(dapur) || '-'"></p>
                                            </div>
                                            <div class="w-6 h-6 shrink-0"></div>
                                        </div>
                                    </div>
                                    <div class="absolute right-4 top-4 flex items-center justify-center w-6 h-6 opacity-0 transition-opacity duration-200 peer-checked:opacity-100">
                                        <svg class="w-5 h-5 text-[var(--color-primary)] stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                                    </div>
                                </label>
                            </template>
                            <template x-if="filteredDapurs.length === 0 && searchQuery">
                                <div class="text-center px-4 text-[var(--color-text-muted)] text-sm py-8">
                                    Tidak ada dapur yang cocok dengan "<span x-text="searchQuery"></span>"
                                </div>
                            </template>
                            <template x-if="filteredDapurs.length === 0 && !searchQuery && !selectedKabupaten">
                                <div class="text-center px-4 text-[var(--color-text-muted)] text-sm py-8">
                                    Pilih Kabupaten/Kota untuk melihat daftar dapur.
                                </div>
                            </template>
                            <template x-if="filteredDapurs.length > 0">
                                <div class="mt-2 flex items-center justify-between gap-2 px-4 pb-3 text-[11px] text-[var(--color-text-muted)]">
                                    <span x-text="rangeText"></span>
                                    <div class="flex items-center gap-1">
                                        <button type="button" :disabled="page === 1" @click="page--"
                                                class="px-2 py-1 border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                                            Sebelumnya
                                        </button>
                                        <span x-text="page + ' / ' + totalPages"></span>
                                        <button type="button" :disabled="page >= totalPages" @click="page++"
                                                class="px-2 py-1 border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                                            Berikutnya
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Hidden input for form submission -->
                        <input type="hidden" id="dapur_id" name="dapur_id" :value="selectedDapurId" required>

                        @error('dapur_id')
                            <p class="flex items-center gap-1 text-xs text-[#EF4444] mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <x-admin::form-field label="Status" name="status" required>
                    <select id="status" name="status" required class="select select-bordered w-full">
                        <option value="online" @selected(old('status', $cctv->status) === 'online')>Online</option>
                        <option value="offline" @selected(old('status', $cctv->status) === 'offline')>Offline</option>
                        <option value="maintenance" @selected(old('status', $cctv->status) === 'maintenance')>Maintenance</option>
                    </select>
                </x-admin::form-field>

                <div class="lg:col-span-2">
                    <x-admin::form-field label="Nama CCTV" name="nama" required>
                        <input id="nama" type="text" name="nama" value="{{ old('nama', $cctv->nama) }}" required
                               class="input input-bordered w-full" placeholder="Contoh: Kamera Depan Gudang">
                    </x-admin::form-field>
                </div>

                <x-admin::form-field label="Area / Section" name="section">
                    <input id="section" type="text" name="section" value="{{ old('section', $cctv->section) }}"
                           class="input input-bordered w-full" placeholder="Contoh: Gudang Bahan, Area Masak, dll">
                </x-admin::form-field>

                <x-admin::form-field label="Nomor Kamera" name="camera_number">
                    <input id="camera_number" type="number" name="camera_number" value="{{ old('camera_number', $cctv->camera_number) }}" min="1" max="8"
                           class="input input-bordered w-full" placeholder="Contoh: 1, 2, 3...">
                </x-admin::form-field>

                <div class="lg:col-span-2">
                    <x-admin::form-field label="RTSP URL" name="rtsp_url">
                        <input id="rtsp_url" type="text" name="rtsp_url" value="{{ old('rtsp_url', $cctv->rtsp_url) }}"
                               class="input input-bordered w-full" placeholder="rtsp://user:pass@ip:554/stream">
                    </x-admin::form-field>
                </div>
            </div>

        </x-admin::panel>

        <div class="flex flex-wrap gap-3 border-t border-[var(--color-border)] pt-4">
            <button type="submit" class="btn btn-primary">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                <span>Perbarui CCTV</span>
            </button>
            <a href="{{ route('admin.cctvs.index') }}" class="btn btn-secondary">
                <span>Batal</span>
            </a>
        </div>
    </form>

@endsection
