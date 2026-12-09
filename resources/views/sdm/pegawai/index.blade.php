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
                <x-heroicon name="upload" class="w-4 h-4" />
                <span>Impor</span>
            </a>
            <a href="{{ route('ruang.sdm.pegawai.export') }}"
               class="btn btn-outline">
                <x-heroicon name="download" class="w-4 h-4" />
                <span>Ekspor</span>
            </a>
            <a href="{{ route('ruang.sdm.pegawai.template') }}"
               class="btn btn-outline">
                <x-heroicon name="document" class="w-4 h-4" />
                <span>Template</span>
            </a>
        @endif
    </x-slot:actions>
</x-admin::page-heading>

<form method="GET" action="{{ route('ruang.sdm.pegawai.index') }}"
      class="flex flex-col sm:flex-row gap-3 mb-6">
    <div class="flex-1">
        <input type="search" name="search"
               value="{{ $search }}"
               placeholder="Cari nama, NIP, atau jabatan…"
               aria-label="Cari pegawai berdasarkan nama, NIP, atau jabatan"
               class="input input-bordered w-full pl-3">
    </div>
    <select name="status_kepegawaian"
            aria-label="Filter status kepegawaian"
            class="select select-bordered text-sm w-full sm:w-48"
            onchange="this.form.submit()">
        <option value="">Semua Status</option>
        <option value="pns" {{ $status === 'pns' ? 'selected' : '' }}>PNS</option>
        <option value="pppk" {{ $status === 'pppk' ? 'selected' : '' }}>PPPK</option>
        <option value="kontrak" {{ $status === 'kontrak' ? 'selected' : '' }}>Kontrak</option>
        <option value="lainnya" {{ $status === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
    </select>
    <button type="submit" class="btn btn-secondary">
        <x-heroicon name="search" class="w-4 h-4" />
        <span>Cari</span>
    </button>
    @if ($search !== '' || $status !== '')
        <a href="{{ route('ruang.sdm.pegawai.index') }}" class="btn btn-outline">Reset</a>
    @endif
</form>

@if ($pegawais->count())
    <div class="overflow-x-auto">
        <table class="table w-full">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th class="text-center">NIP</th>
                    <th>Jabatan</th>
                    <th class="hidden lg:table-cell">Unit</th>
                    <th class="text-center">Status</th>
                    <th class="hidden lg:table-cell text-right">Tanggal Masuk</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pegawais as $pegawai)
                    <tr>
                        <td class="font-medium">
                            <a href="{{ route('ruang.sdm.pegawai.show', $pegawai) }}"
                               class="hover:text-[var(--color-primary)]">
                                {{ $pegawai->nama }}
                            </a>
                        </td>
                        <td class="text-xs text-[var(--color-text-muted)] font-mono text-center">{{ $pegawai->nip ?? '-' }}</td>
                        <td>{{ $pegawai->jabatan ?? '-' }}</td>
                        <td class="hidden lg:table-cell">{{ $pegawai->unit ?? '-' }}</td>
                        <td class="text-center">
                            <span class="badge badge-{{ $pegawai->status_kepegawaian === 'pns' ? 'success' : ($pegawai->status_kepegawaian === 'pppk' ? 'info' : 'warning') }}">
                                {{ ucfirst($pegawai->status_kepegawaian ?? '-') }}
                            </span>
                        </td>
                        <td class="hidden lg:table-cell text-right text-xs text-[var(--color-text-muted)]">
                            {{ $pegawai->tanggal_masuk ? $pegawai->tanggal_masuk->format('d M Y') : '-' }}
                        </td>
                        <td class="text-right">
                            <div class="flex items-center gap-2 justify-end">
                                <a href="{{ route('ruang.sdm.pegawai.show', $pegawai) }}"
                                   class="btn btn-xs btn-outline"
                                   title="Detail {{ $pegawai->nama }}"
                                   aria-label="Detail {{ $pegawai->nama }}">
                                    <x-heroicon name="eye" class="w-3 h-3" />
                                </a>
                                @if ($pegawaiAccess['full'] ?? false)
                                    <a href="{{ route('ruang.sdm.pegawai.edit', $pegawai) }}"
                                       class="btn btn-xs btn-outline"
                                       title="Edit {{ $pegawai->nama }}"
                                       aria-label="Edit {{ $pegawai->nama }}">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </a>
                                    <button type="button"
                                            @click="$dispatch('delete-pegawai', { url: '{{ route('ruang.sdm.pegawai.destroy', $pegawai) }}', name: @js($pegawai->nama) })"
                                            class="btn btn-xs btn-error"
                                            title="Hapus {{ $pegawai->nama }}"
                                            aria-label="Hapus {{ $pegawai->nama }}">
                                        <x-heroicon name="trash" class="w-3 h-3" />
                                    </button>
                                @endif
                            </div>
                        </td>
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
@elseif ($search !== '' || $status !== '')
    <x-admin::empty-state title="Pegawai Tidak Ditemukan" message="Tidak ada pegawai yang cocok dengan pencarian atau filter status yang dipilih.">
        <x-slot:action>
            <a href="{{ route('ruang.sdm.pegawai.index') }}" class="btn btn-outline mt-4 inline-block">Reset Filter</a>
        </x-slot:action>
    </x-admin::empty-state>
@else
    <x-admin::empty-state title="Belum Ada Pegawai" message="Tambah data pegawai pertama untuk divisi SDM.">
        @if ($pegawaiAccess['full'] ?? false)
            <x-slot:action>
                <a href="{{ route('ruang.sdm.pegawai.create') }}" class="btn btn-primary mt-4 inline-block">Tambah Pegawai</a>
            </x-slot:action>
        @endif
    </x-admin::empty-state>
@endif

@if ($pegawaiAccess['full'] ?? false)
    <x-admin::confirm-modal event="delete-pegawai" title="Hapus Pegawai" confirm-label="Hapus" confirm-class="btn btn-error" method="DELETE">
        <x-slot:icon>
            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
        </x-slot:icon>
        <x-slot:description>
            Hapus pegawai <span x-text="name" class="font-semibold"></span>? Data akan dipindahkan ke arsip dan tidak tampil lagi di daftar pegawai.
        </x-slot:description>
    </x-admin::confirm-modal>
@endif
@endsection
