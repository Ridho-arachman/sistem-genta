@extends('admin.layouts.app', ['pageTitle' => 'Impor Pegawai'])

@section('page_content')
<x-admin::page-heading eyebrow="SDM · Pegawai" title="Impor Pegawai" subtitle="Impor data pegawai dari file Excel atau CSV.">
    <x-slot:actions>
        <a href="{{ route('ruang.sdm.pegawai.index') }}"
           class="btn btn-secondary">Kembali</a>
    </x-slot:actions>
</x-admin::page-heading>

<div class="max-w-3xl mx-auto space-y-6">
    @if (session()->has('import_success'))
        @php $failedCount = (int) session('import_failed', 0); @endphp
        <div class="border rounded-lg p-4 {{ $failedCount > 0 ? 'bg-amber-50 border-amber-200' : 'bg-green-50 border-green-200' }}">
            <h3 class="text-sm font-semibold mb-1 {{ $failedCount > 0 ? 'text-amber-800' : 'text-green-800' }}">Hasil Impor</h3>
            <p class="text-sm {{ $failedCount > 0 ? 'text-amber-700' : 'text-green-700' }}">
                {{ (int) session('import_success') }} pegawai berhasil diimpor.
            </p>
            @if ($failedCount > 0)
                <p class="text-sm text-amber-700 mt-2">{{ $failedCount }} baris gagal diimpor:</p>
                <ul class="text-xs text-amber-600 mt-1 list-disc pl-4 max-h-40 overflow-y-auto">
                    @foreach ((array) session('import_errors', []) as $error)
                        <li>
                            Baris {{ $error['row'] }} ({{ $error['nama'] }}):
                            {{ implode('; ', (array) $error['errors']) }}
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('ruang.sdm.pegawai.import') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <x-admin::panel title="Pilih File" icon="upload">
            <div class="space-y-4">
                <x-admin::form-field label="File Excel/CSV" name="file" required hint="Format .xlsx atau .csv, maksimal 2MB.">
                    <input id="file" type="file" name="file"
                           accept=".xlsx,.csv"
                           class="file-input file-input-bordered w-full">
                </x-admin::form-field>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="btn btn-primary">
                        <x-heroicon name="upload" class="w-4 h-4" />
                        <span>Impor Data</span>
                    </button>
                    <a href="{{ route('ruang.sdm.pegawai.template') }}"
                       class="btn btn-outline">
                        <x-heroicon name="download" class="w-4 h-4" />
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
    </form>
</div>
@endsection
