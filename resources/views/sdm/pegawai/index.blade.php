@extends('admin.layouts.app', ['pageTitle' => 'Data Pegawai'])

@section('page_content')
<x-admin::page-heading eyebrow="SDM · Pegawai" title="Data Pegawai" subtitle="Kelola data pegawai divisi SDM.">
    <x-slot:actions>
        @if ($pegawaiAccess['full'] ?? false)
            <a href="{{ route('ruang.sdm.pegawai.create') }}"
               class="btn btn-primary">
                <x-heroicon name="plus" class="w-4 h-4" />
                <span>Tambah Pegawai</span>
            </a>
            <a href="{{ route('ruang.sdm.pegawai.import.form') }}"
               class="btn btn-secondary">
                <x-heroicon name="arrow-top-right-on-square" class="w-4 h-4" />
                <span>Impor</span>
            </a>
            <a href="{{ route('ruang.sdm.pegawai.export') }}"
               class="btn btn-outline">
                <x-heroicon name="arrow-down-tray" class="w-4 h-4" />
                <span>Ekspor</span>
            </a>
            <a href="{{ route('ruang.sdm.pegawai.template') }}"
               class="btn btn-outline">
                <x-heroicon name="document-download" class="w-4 h-4" />
                <span>Template</span>
            </a>
        @endif
    </x-slot:actions>
</x-admin::page-heading>

<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <form method="GET" action="{{ route('ruang.sdm.pegawai.index') }}"
          class="flex flex-col lg:flex-row gap-3 w-full lg:w-auto">
        <div class="flex-1">
            <input type="text" name="search"
                   value="{{ $search }}"
                   placeholder="Cari nama, NIP, atau jabatan…"
                   class="input input-bordered w-full pl-3">
        </div>
        <select name="status_kepegawaian"
                class="select select-bordered text-sm w-full lg:w-48">
            <option value="">Semua Status</option>
            <option value="pns" {{ $status === 'pns' ? 'selected' : '' }}>PNS</option>
            <option value="pppk" {{ $status === 'pppk' ? 'selected' : '' }}>PPPK</option>
            <option value="kontrak" {{ $status === 'kontrak' ? 'selected' : '' }}>Kontrak</option>
            <option value="lainnya" {{ $status === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
        </select>
    </form>
</div>

@if ($pegawais->count())
    <div class="overflow-x-auto">
        <table class="table w-full">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th class="text-center">NIP</th>
                    <th>Jabatan</th>
                    <th>Unit</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Tanggal Masuk</th>
                    @if ($pegawaiAccess['full'] ?? false)
                        <th class="text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($pegawais as $pegawai)
                    <tr>
                        <td class="font-medium">{{ $pegawai->nama }}</td>
                        <td class="text-xs text-[var(--color-text-muted)] font-mono text-center">{{ $pegawai->nip ?? '-' }}</td>
                        <td>{{ $pegawai->jabatan ?? '-' }}</td>
                        <td>{{ $pegawai->unit ?? '-' }}</td>
                        <td class="text-center">
                            <span class="badge badge-{{ $pegawai->status_kepegawaian === 'pns' ? 'success' : ($pegawai->status_kepegawaian === 'pppk' ? 'info' : 'warning') }}">
                                {{ ucfirst($pegawai->status_kepegawaian ?? '-') }}
                            </span>
                        </td>
                        <td class="text-right text-xs text-[var(--color-text-muted)]">
                            {{ $pegawai->tanggal_masuk ? $pegawai->tanggal_masuk->format('d M Y') : '-' }}
                        </td>
                        @if ($pegawaiAccess['full'] ?? false)
                            <td class="text-right">
                                <div class="flex items-center gap-2 justify-end">
                                    <a href="{{ route('ruang.sdm.pegawai.edit', $pegawai) }}"
                                       class="btn btn-xs btn-outline">
                                        <x-heroicon name="pencil" class="w-3 h-3" />
                                    </a>
                                    <form action="{{ route('ruang.sdm.pegawai.destroy', $pegawai) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Hapus pegawai \"{{ addslashes($pegawai->nama) }}\"?')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-xs btn-error">
                                            <x-heroicon name="trash" class="w-3 h-3" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-6">
        <div class="text-xs text-[var(--color-text-muted)]">
            Menampilkan {{ $pegawais->firstItem() }}–{{ $pegawais->lastItem() }} dari {{ $pegawais->total() }} pegawai
        </div>
        {{ $pegawais->links() }}
    </div>
@else
    <x-admin::empty-state title="Belum Ada Pegawai" message="Tambah data pegawai pertama untuk divisi SDM.">
        @if ($pegawaiAccess['full'] ?? false)
            <x-slot:action>
                <a href="{{ route('ruang.sdm.pegawai.create') }}" class="btn btn-primary mt-4 inline-block">Tambah Pegawai</a>
            </x-slot:action>
        @endif
    </x-admin::empty-state>
@endif
@endsection
