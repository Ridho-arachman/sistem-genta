@extends('admin.layouts.app', ['pageTitle' => 'Impor Pegawai'])

@section('page_content')
<x-admin::page-heading eyebrow="SDM · Pegawai" title="Impor Pegawai" subtitle="Impor data pegawai dari file Excel atau CSV.">
    <x-slot:actions>
        <a href="{{ route('ruang.sdm.pegawai.index') }}"
           class="btn btn-secondary">Kembali</a>
    </x-slot:actions>
</x-admin::page-heading>

<div class="max-w-3xl mx-auto">
    <form method="POST" action="{{ route('ruang.sdm.pegawai.import') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <x-admin::panel title="Pilih File" icon="arrow-top-right-on-square">
            <div class="space-y-4">
                <x-admin::form-field label="File Excel/CSV" name="file" required>
                    <input id="file" type="file" name="file"
                           accept=".xlsx,.csv"
                           class="file-input file-input-bordered w-full">
                    <p class="text-[11px] text-[var(--color-text-muted)] mt-1">
                        Format yang didukung: .xlsx, .csv. Maksimal 2MB.
                    </p>
                    @if ($errors->has('file'))
                        <p class="text-xs text-[#EF4444] mt-1">{{ $errors->first('file') }}</p>
                    @endif
                </x-admin::form-field>

                <div class="flex gap-3">
                    <button type="submit" class="btn btn-primary">
                        <x-heroicon name="arrow-top-right-on-square" class="w-4 h-4" />
                        <span>Impor Data</span>
                    </button>
                    <a href="{{ route('ruang.sdm.pegawai.template') }}"
                       class="btn btn-outline">
                        <x-heroicon name="document-download" class="w-4 h-4" />
                        <span>Unduh Template</span>
                    </a>
                </div>

                <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                    <h3 class="text-sm font-semibold text-amber-800 mb-2">Panduan Impor</h3>
                    <ul class="text-sm text-amber-700 space-y-1 list-disc pl-4">
                        <li>Baris pertama harus berisi header kolom (nama, nip, jabatan, unit, status_kepegawaian, email, telepon, tanggal_masuk, user_id).</li>
                        <li>Kolom <code>user_id</code> diisi manual (ID user ULID), kosongkan jika tidak ada akun login.</li>
                        <li>status_kepegawaian: pns, pppk, kontrak, atau lainnya.</li>
                        <li>tanggal_masuk dalam format YYYY-MM-DD.</li>
                        <li>Baris yang gagal divalidasi akan dilaporkan tanpa menggagalkan seluruh impor.</li>
                        <li>NIP harus unik.</li>
                    </ul>
                </div>
            </div>
        </x-admin::panel>

        @if (session('import_success'))
            <div class="bg-green-50 border border-green-200 rounded-lg p-4">
                <h3 class="text-sm font-semibold text-green-800 mb-1">Impor selesai</h3>
                <p class="text-green-700 text-sm">{{ session('import_success') }} pegawai berhasil diimpor.</p>
                @if (session('import_failed') > 0)
                    <p class="text-amber-700 text-sm mt-2">{{ session('import_failed') }} baris gagal diimpor:</p>
                    <ul class="text-xs text-amber-600 mt-1 list-disc pl-4 max-h-40 overflow-y-auto">
                        @foreach (session('import_errors') as $error)
                            <li>
                                Baris {{ $error['row'] }} ({{ $error['nama'] }}):
                                @foreach ($error['errors'] as $err)
                                    {{ $err }}
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </form>
</div>
@endsection
