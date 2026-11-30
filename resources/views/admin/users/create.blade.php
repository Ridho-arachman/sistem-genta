@extends('admin.layouts.app', ['pageTitle' => 'Tambah User Baru'])

@section('page_content')
<div class="max-w-5xl mx-auto">
    <x-admin::page-heading title="Tambah User Baru" subtitle="Hanya bisa mendaftarkan role: Pengawas, Pimpinan, Kepala Dapur" />

    <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-6" x-data="userForm(@js($dapurData))" x-cloak>
        @csrf

        <x-admin::panel title="Data Pengguna">
            <x-slot:iconSvg>♙</x-slot:iconSvg>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Nama Lengkap --}}
                <x-admin::form-field label="Nama Lengkap" name="name" required class="lg:col-span-1">
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name"
                               class="input input-bordered pl-10" placeholder="Masukkan nama lengkap">
                    </div>
                </x-admin::form-field>

                {{-- Email --}}
                <x-admin::form-field label="Email" name="email" required class="lg:col-span-1">
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                               class="input input-bordered pl-10" placeholder="Masukkan email">
                    </div>
                </x-admin::form-field>

                {{-- Role --}}
                <x-admin::form-field label="Role" name="role" required class="lg:col-span-1">
                    <select id="role" name="role" required class="select select-bordered" x-model="selectedRole" @change="handleRoleChange()">
                        <option value="">Pilih role</option>
                        <option value="pengawas">Pengawas</option>
                        <option value="pimpinan">Pimpinan</option>
                        <option value="kepala_dapur">Kepala Dapur</option>
                    </select>
                </x-admin::form-field>

                {{-- Dapur Assignment (full width) --}}
                <div class="flex flex-col gap-1.5 lg:col-span-2">
                    <!-- Kepala Dapur -->
                    <template x-if="selectedRole === 'kepala_dapur'">
                        <div x-transition x-data="dapurMultiSelect('single')">
                            <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]" for="dapur_id">Dapur <span class="text-xs text-[var(--color-primary)]">*</span></label>

                            <div class="flex flex-col gap-1.5">
                                <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]" for="kabupaten_kota">Kabupaten / Kota <span class="text-xs text-[var(--color-primary)]">*</span></label>
                                <select id="kabupaten_kota" name="kabupaten_kota" :value="selectedKabupatenKota" @change="handleKabupatenChange($event.target.value)"
                                        class="select select-bordered text-sm w-full">
                                    <option value="">-- Pilih Kabupaten/Kota --</option>
                                    @foreach ($kabupatenKota as $kab)
                                        <option value="{{ $kab }}">{{ $kab }}</option>
                                    @endforeach
                                </select>
                                <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]" for="filterKecamatan">Kecamatan</label>
                                <select id="filterKecamatan" name="filterKecamatan" x-model="filterKecamatan" @change="resetPage()"
                                        class="select select-bordered text-sm w-full">
                                    <option value="">-- Semua Kecamatan --</option>
                                    <template x-for="kec in kecamatanOptions" :key="kec">
                                        <option :value="kec" x-text="kec"></option>
                                    </template>
                                </select>
                            </div>

                            <!-- Search input -->
                            <div class="relative mt-2 mb-2">
                                <svg class="pointer-events-none absolute left-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                <input type="text"
                                       x-model="searchQuery"
                                       placeholder="Cari dapur..."
                                       class="input input-bordered pl-10"
                                       autocomplete="off">
                            </div>

                            <!-- Selected chip -->
                            <div x-show="selectedIds.length > 0" class="mt-2 flex flex-wrap gap-2" x-transition>
                                <template x-for="id in selectedIds" :key="id">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-sm font-medium bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                                        <span x-text="getDapurName(id)"></span>
                                        <button type="button" @click="removeDapur(id)" class="hover:text-[var(--color-primary)]/70 focus:outline-none" aria-label="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </span>
                                </template>
                            </div>

                            <!-- Dapur list (card-based) + pagination -->
                            <div class="mt-2 max-h-60 overflow-y-auto border border-[var(--color-border)] rounded-lg bg-white">
                                <template x-for="dapur in paginatedDapurs" :key="dapur.id">
                                    <label class="group relative block cursor-pointer">
                                        <input type="checkbox"
                                               :value="dapur.id"
                                               :checked="selectedIds.includes(dapur.id)"
                                               @change="toggleDapur(dapur.id)"
                                               class="sr-only peer">
                                        <div class="p-4 border-b border-[var(--color-border)] last:border-0 hover:bg-[var(--color-surface)]/50 transition-colors peer-checked:border-[var(--color-primary)] peer-checked:bg-[var(--color-primary)]/5">
                                            <div class="flex items-center justify-between">
                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center gap-2 mb-1">
                                                        <h3 class="text-sm font-semibold text-[var(--color-secondary)] line-clamp-2" x-text="dapur.nama"></h3>
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-[var(--color-primary)]/10 text-[var(--color-primary)]">Dapur</span>
                                                    </div>
                                                    <p class="text-xs text-[var(--color-text-muted)] truncate" x-text="dapur.wilayah"></p>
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
                                <template x-if="filteredDapurs.length === 0 && !searchQuery && selectedKabupatenKota">
                                    <div class="text-center px-4 text-[var(--color-text-muted)] text-sm py-8">
                                        Pilih kecamatan untuk melihat dapur yang tersedia.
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
                            <input type="hidden" id="dapur_id" name="dapur_id" :value="kepalaDapurId" required>

                            <!-- Warning if dapur already has kepala -->
                            <div x-show="selectedKepalaDapur" class="mt-2 p-3 bg-amber-50 border border-amber-200 rounded-lg text-amber-800 text-sm" x-transition>
                                <span class="font-medium">Perhatian: </span>
                                <span x-text="'Dapur ini sudah memiliki Kepala Dapur: ' + selectedKepalaDapur"></span>
                                <br><span class="font-medium">Dapur ini tidak bisa ditimpa. Ubah atau hapus Kepala Dapur lama terlebih dahulu.</span>
                            </div>
                            @error('dapur_id')
                                <p class="flex items-center gap-1 text-xs text-[#EF4444] mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </template>

                    <!-- Pengawas -->
                    <template x-if="selectedRole === 'pengawas'">
                        <div x-transition x-data="dapurMultiSelect()">
                            <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]" for="dapur_ids">Dapur yang Diawasi <span class="text-xs text-[var(--color-primary)]">*</span></label>
                            
                            <div class="flex flex-col gap-1.5">
                                <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]" for="kabupaten_kota">Kabupaten / Kota <span class="text-xs text-[var(--color-primary)]">*</span></label>
                                <select id="kabupaten_kota" name="kabupaten_kota" :value="selectedKabupatenKota" @change="handleKabupatenChange($event.target.value)"
                                        class="select select-bordered text-sm w-full">
                                    <option value="">-- Pilih Kabupaten/Kota --</option>
                                    @foreach ($kabupatenKota as $kab)
                                        <option value="{{ $kab }}">{{ $kab }}</option>
                                    @endforeach
                                </select>
                                <p class="text-[11px] text-[var(--color-text-muted)]">Maksimal 5 dapur dalam satu kabupaten/kota yang dipilih.</p>
                                <label class="flex items-center gap-1.5 text-[13px] font-semibold text-[var(--color-secondary)]" for="filterKecamatan">Kecamatan</label>
                                <select id="filterKecamatan" name="filterKecamatan" x-model="filterKecamatan" @change="resetPage()"
                                        class="select select-bordered text-sm w-full">
                                    <option value="">-- Semua Kecamatan --</option>
                                    <template x-for="kec in kecamatanOptions" :key="kec">
                                        <option :value="kec" x-text="kec"></option>
                                    </template>
                                </select>
                            </div>

                            <!-- Search input -->
                            <div class="relative mt-2 mb-2">
                                <svg class="pointer-events-none absolute left-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                <input type="text" 
                                       x-model="searchQuery" 
                                       placeholder="Cari dapur..."
                                       class="input input-bordered pl-10"
                                       autocomplete="off">
                            </div>
                            
                            <!-- Selected chips -->
                            <div x-show="selectedDapurIds.length > 0" class="mt-2 flex flex-wrap gap-2" x-transition>
                                <template x-for="id in selectedDapurIds" :key="id">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-sm font-medium bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                                        <span x-text="getDapurName(id)"></span>
                                        <button type="button" @click="removeDapur(id)" class="hover:text-[var(--color-primary)]/70 focus:outline-none" aria-label="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </span>
                                </template>
                            </div>

                            <!-- Dapur list (card-based) + pagination -->
                            <div class="mt-2 max-h-60 overflow-y-auto border border-[var(--color-border)] rounded-lg bg-white">
                                <template x-for="dapur in paginatedDapurs" :key="dapur.id">
                                    <label class="group relative block cursor-pointer">
                                        <input type="checkbox"
                                               :value="dapur.id"
                                               :checked="selectedIds.includes(dapur.id)"
                                               @change="toggleDapur(dapur.id)"
                                               class="sr-only peer">
                                        <div class="p-4 border-b border-[var(--color-border)] last:border-0 hover:bg-[var(--color-surface)]/50 transition-colors peer-checked:border-[var(--color-primary)] peer-checked:bg-[var(--color-primary)]/5">
                                            <div class="flex items-center justify-between">
                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center gap-2 mb-1">
                                                        <h3 class="text-sm font-semibold text-[var(--color-secondary)] line-clamp-2" x-text="dapur.nama"></h3>
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-[var(--color-primary)]/10 text-[var(--color-primary)]">Dapur</span>
                                                    </div>
                                                    <p class="text-xs text-[var(--color-text-muted)] truncate" x-text="dapur.wilayah"></p>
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
                                <template x-if="filteredDapurs.length === 0 && !searchQuery && selectedKabupatenKota">
                                    <div class="text-center px-4 text-[var(--color-text-muted)] text-sm py-8">
                                        Pilih kecamatan untuk melihat dapur yang tersedia.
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

                            <!-- Hidden inputs for form submission -->
                            <template x-for="id in selectedDapurIds" :key="id">
                                <input type="hidden" name="dapur_ids[]" :value="id">
                            </template>

                            <p class="text-[11px] text-[var(--color-text-muted)] mt-2" x-text="'Dipilih: ' + selectedDapurIds.length + ' dapur'"></p>
                            @error('dapur_ids')
                                <p class="flex items-center gap-1 text-xs text-[#EF4444] mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </template>

                    <!-- Pimpinan - no dapur assignment -->
                    <template x-if="selectedRole === 'pimpinan'">
                        <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <div>
                                    <p class="font-medium text-blue-800">Role Pimpinan tidak memerlukan assignment dapur</p>
                                    <p class="text-sm text-blue-700">Pimpinan memiliki akses read-only ke semua dapur dan laporan.</p>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Default: select role first -->
                    <template x-if="!selectedRole">
                        <div class="p-4 bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg">
                            <div class="flex items-center gap-3 text-[var(--color-text-muted)]">
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <span>Pilih role terlebih dahulu untuk melihat opsi assignment dapur</span>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Password --}}
                <x-admin::form-field label="Password" name="password" required hint="Minimal 8 karakter" class="lg:col-span-1">
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        <input id="password" type="password" name="password" required autocomplete="new-password"
                               class="input input-bordered pl-10" placeholder="Minimal 8 karakter">
                    </div>
                </x-admin::form-field>

                {{-- Konfirmasi Password --}}
                <x-admin::form-field label="Konfirmasi Password" name="password_confirmation" required class="lg:col-span-1">
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                               class="input input-bordered pl-10" placeholder="Ulangi password">
                    </div>
                </x-admin::form-field>
            </div>
        </x-admin::panel>

        {{-- Form Actions (full width) --}}
        <div class="lg:col-span-2 flex justify-end gap-3 pt-4 border-t border-[var(--color-border)]">
            <a href="{{ route('admin.users') }}" class="btn btn-secondary">
                <span>Batal</span>
            </a>
            <button type="submit" class="btn btn-primary">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                <span>Simpan User</span>
            </button>
        </div>
    </form>
</div>
@endsection
