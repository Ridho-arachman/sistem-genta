@extends('admin.layouts.app', ['pageTitle' => 'Detail Pegawai'])

@section('page_content')
<x-admin::page-heading eyebrow="SDM · Pegawai" title="Detail Pegawai" subtitle="{{ $pegawai->nama }}">
    <x-slot:actions>
        @if ($pegawaiAccess['full'] ?? false)
            <a href="{{ route('ruang.sdm.pegawai.edit', $pegawai) }}"
               class="btn btn-secondary">
                <x-heroicon name="pencil" class="w-3 h-3 mr-1" />
                <span>Edit</span>
            </a>
        @endif
        <a href="{{ route('ruang.sdm.pegawai.index') }}"
           class="btn btn-outline">Kembali</a>
    </x-slot:actions>
</x-admin::page-heading>

<div class="max-w-3xl mx-auto">
    <div class="card border border-[var(--color-border)] bg-base-100 shadow-sm">
        <div class="card-body">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6 mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-[var(--color-secondary)] mb-2">{{ $pegawai->nama }}</h1>
                    <div class="flex items-center gap-4 text-[var(--color-text-muted)] text-sm">
                        <span class="badge badge-{{ $pegawai->status_kepegawaian === 'pns' ? 'success' : ($pegawai->status_kepegawaian === 'pppk' ? 'info' : 'warning') }}">
                            {{ ucfirst($pegawai->status_kepegawaian ?? '-') }}
                        </span>
                        @if ($pegawai->nip)
                            <span>NIP: {{ $pegawai->nip }}</span>
                        @endif
                        @if ($pegawai->user_id)
                            <span>User ID: {{ $pegawai->user_id }}</span>
                        @endif
                    </div>
                    <div class="mt-4">
                        <p class="text-sm text-[var(--color-text-muted)] font-medium">Jabatan</p>
                        <p class="text-lg">{{ $pegawai->jabatan ?? '-' }}</p>
                        <p class="text-sm text-[var(--color-text-muted)] font-medium mt-2">Unit</p>
                        <p class="text-lg">{{ $pegawai->unit ?? '-' }}</p>
                    </div>
                </div>
                <div class="lg:w-64">
                    @if ($pegawai->foto)
                        <img src="{{ Storage::url($pegawai->foto) }}"
                             alt="{{ $pegawai->nama }}"
                             class="w-full h-64 rounded-lg border border-[var(--color-border)] object-cover h-64">
                    @else
                        <div class="w-full h-64 bg-[var(--color-surface)] rounded-lg border border-[var(--color-border)] flex items-center justify-center">
                            <p class="text-[var(--color-text-muted)] text-sm">Tidak ada foto</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-[var(--color-surface)] rounded-lg p-4 border border-[var(--color-border)]">
                    <p class="text-xs text-[var(--color-text-muted)] font-medium uppercase mb-2">Email</p>
                    <p class="text-lg">{{ $pegawai->email ?? '-' }}</p>
                </div>
                <div class="bg-[var(--color-surface)] rounded-lg p-4 border border-[var(--color-border)]">
                    <p class="text-xs text-[var(--color-text-muted)] font-medium uppercase mb-2">Telepon</p>
                    <p class="text-lg">{{ $pegawai->telepon ?? '-' }}</p>
                </div>
                <div class="bg-[var(--color-surface)] rounded-lg p-4 border border-[var(--color-border)]">
                    <p class="text-xs text-[var(--color-text-muted)] font-medium uppercase mb-2">Tanggal Masuk</p>
                    <p class="text-lg">{{ $pegawai->tanggal_masuk?->format('d M Y') ?? '-' }}</p>
                </div>
                <div class="bg-[var(--color-surface)] rounded-lg p-4 border border-[var(--color-border)]">
                    <p class="text-xs text-[var(--color-text-muted)] font-medium uppercase mb-2">Dibuat Pada</p>
                    <p class="text-lg">{{ $pegawai->created_at->format('d M Y H:i') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
