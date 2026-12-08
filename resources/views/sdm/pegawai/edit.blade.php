@extends('admin.layouts.app', ['pageTitle' => 'Edit Pegawai'])

@section('page_content')
<x-admin::page-heading eyebrow="SDM · Pegawai" title="Edit Pegawai" subtitle="Ubah data pegawai {{ $pegawai->nama }}.">
    <x-slot:actions>
        <a href="{{ route('ruang.sdm.pegawai.index') }}"
           class="btn btn-secondary">Kembali</a>
    </x-slot:actions>
</x-admin::page-heading>

<div class="max-w-3xl mx-auto">
    <form method="POST" action="{{ route('ruang.sdm.pegawai.update', $pegawai) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf @method('PUT')

        <x-admin::panel title="Data Pegawai" icon="pencil">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Nama Lengkap --}}
                <x-admin::form-field label="Nama Lengkap" name="nama" required>
                    <input id="nama" type="text" name="nama"
                           value="{{ old('nama', $pegawai->nama) }}" required
                           class="input input-bordered w-full pl-3"
                           placeholder="Masukkan nama lengkap pegawai">
                </x-admin::form-field>

                {{-- NIP --}}
                <x-admin::form-field label="NIP" name="nip" hint="Nomor Induk Pegawai, boleh dikosongkan">
                    <input id="nip" type="text" name="nip"
                           value="{{ old('nip', $pegawai->nip) }}"
                           class="input input-bordered w-full pl-3"
                           placeholder="Masukkan NIP">
                    @if ($errors->has('nip'))
                        <p class="text-xs text-[#EF4444] mt-1">{{ $errors->first('nip') }}</p>
                    @endif
                </x-admin::form-field>

                {{-- Jabatan --}}
                <x-admin::form-field label="Jabatan" name="jabatan">
                    <input id="jabatan" type="text" name="jabatan"
                           value="{{ old('jabatan', $pegawai->jabatan) }}"
                           class="input input-bordered w-full pl-3"
                           placeholder="Masukkan jabatan">
                </x-admin::form-field>

                {{-- Unit --}}
                <x-admin::form-field label="Unit" name="unit">
                    <input id="unit" type="text" name="unit"
                           value="{{ old('unit', $pegawai->unit) }}"
                           class="input input-bordered w-full pl-3"
                           placeholder="Masukkan unit kerja">
                </x-admin::form-field>

                {{-- Status Kepegawaian --}}
                <x-admin::form-field label="Status Kepegawaian" name="status_kepegawaian">
                    <select id="status_kepegawaian" name="status_kepegawaian"
                            class="select select-bordered w-full">
                        <option value="" {{ old('status_kepegawaian', $pegawai->status_kepegawaian) === '' ? 'selected' : '' }}>Pilih status</option>
                        <option value="pns" {{ old('status_kepegawaian', $pegawai->status_kepegawaian) === 'pns' ? 'selected' : '' }}>PNS</option>
                        <option value="pppk" {{ old('status_kepegawaian', $pegawai->status_kepegawaian) === 'pppk' ? 'selected' : '' }}>PPPK</option>
                        <option value="kontrak" {{ old('status_kepegawaian', $pegawai->status_kepegawaian) === 'kontrak' ? 'selected' : '' }}>Kontrak</option>
                        <option value="lainnya" {{ old('status_kepegawaian', $pegawai->status_kepegawaian) === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                    </select>
                </x-admin::form-field>

                {{-- Email --}}
                <x-admin::form-field label="Email" name="email">
                    <input id="email" type="email" name="email"
                           value="{{ old('email', $pegawai->email) }}"
                           class="input input-bordered w-full pl-3"
                           placeholder="Masukkan email">
                </x-admin::form-field>

                {{-- Telepon --}}
                <x-admin::form-field label="Telepon" name="telepon">
                    <input id="telepon" type="text" name="telepon"
                           value="{{ old('telepon', $pegawai->telepon) }}"
                           class="input input-bordered w-full pl-3"
                           placeholder="Masukkan nomor telepon">
                </x-admin::form-field>

                {{-- Tanggal Masuk --}}
                <x-admin::form-field label="Tanggal Masuk" name="tanggal_masuk">
                    <input id="tanggal_masuk" type="date" name="tanggal_masuk"
                           value="{{ old('tanggal_masuk', $pegawai->tanggal_masuk?->format('Y-m-d')) }}"
                           class="input input-bordered w-full pl-3">
                </x-admin::form-field>

                {{-- Foto --}}
                <div class="lg:col-span-2">
                    <x-admin::form-field label="Foto" name="foto" hint="JPG, JPEG, PNG, WEMP. Maks 2MB. Kosongkan untuk tetap gunakan foto lama.">
                        <input id="foto" type="file" name="foto"
                               accept="image/jpeg,image/png,image/webp"
                               class="file-input file-input-bordered w-full">
                        @if ($pegawai->foto)
                            <div class="mt-2">
                                <p class="text-xs text-[var(--color-text-muted)]">Foto saat ini:</p>
                                <img src="{{ Storage::url($pegawai->foto) }}"
                                     alt="{{ $pegawai->nama }}"
                                     class="max-w-xs max-h-40 rounded border border-[var(--color-border)]">
                            </div>
                        @endif
                        @if ($errors->has('foto'))
                            <p class="text-xs text-[#EF4444] mt-1">{{ $errors->first('foto') }}</p>
                        @endif
                    </x-admin::form-field>
                </div>

                {{-- User ID --}}
                <x-admin::form-field label="User ID (Opsional)" name="user_id" hint="Diisi manual jika pegawai punya akun login. Kosongkan jika tidak.">
                    <input id="user_id" type="text" name="user_id"
                           value="{{ old('user_id', $pegawai->user_id) }}"
                           class="input input-bordered w-full pl-3"
                           placeholder="Masukkan ID user (ULID)">
                </x-admin::form-field>
            </div>
        </x-admin::panel>

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary">
                <x-heroicon name="save" class="w-4 h-4" />
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>
</div>
@endsection
