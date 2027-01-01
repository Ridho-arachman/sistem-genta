@extends('admin.layouts.app', ['pageTitle' => 'Detail Laporan'])

@section('page_content')
<x-ui::page-heading eyebrow="Genta · Admin Panel" title="Detail Laporan" subtitle="Hasil pemeriksaan dan audit laporan penemuan" />

<div x-data="{ photoPreview: false, photoSrc: '', openPhoto(src) { this.photoSrc = src; this.photoPreview = true; } }" @keydown.escape.window="photoPreview = false">
<x-ui::panel id="laporanDetail" title="Informasi Laporan" icon="document">

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <div class="mb-4">
                <p class="text-sm text-text-muted">Tanggal Laporan</p>
                <p class="font-semibold text-secondary">{{ $laporan->created_at->format('d M Y') }}</p>
            </div>
            <div class="mb-4">
                <p class="text-sm text-text-muted">Lokasi / Dapur</p>
                <p class="font-semibold text-secondary">{{ $laporan->dapur->nama ?? '-' }}</p>
            </div>
            <div class="mb-4">
                <p class="text-sm text-text-muted">Pengawas</p>
                <p class="font-semibold text-secondary">{{ $laporan->createdBy->name ?? '-' }}</p>
            </div>
            <div class="mb-4">
                <p class="text-sm text-text-muted">Alamat Lokasi</p>
                <p class="font-semibold text-secondary">{{ $laporan->address ?? '-' }}</p>
            </div>
        </div>
        <div>
            <div class="mb-4">
                <p class="text-sm text-text-muted">Status Saat Ini</p>
                <span class="badge {{ match($laporan->status->value) { 'diperiksa' => 'badge-success', 'temuan' => 'badge-error', 'tindak lanjut' => 'badge-warning', 'selesai' => 'badge-success', default => 'badge-secondary' } }}">{{ ucfirst($laporan->status->value) }}</span>
            </div>
            <div class="mb-4">
                <p class="text-sm text-text-muted mb-2">Koordinat GPS</p>
                <p class="font-mono text-sm font-semibold text-secondary">{{ $laporan->latitude }}, {{ $laporan->longitude }}</p>
            </div>
            <div class="mb-4">
                <p class="text-sm text-text-muted mb-2">Deskripsi Temuan</p>
                <p class="text-sm text-text whitespace-pre-wrap">{{ $laporan->catatan ?? 'Belum ada catatan temuan dari pengawas.' }}</p>
            </div>
        </div>
    </div>

    <!-- Hasil Pemeriksaan per Indikator -->
    <div class="mt-6 border-t border-border pt-6">
        <p class="text-sm text-text-muted mb-2">Hasil Pemeriksaan per Indikator</p>
        @php
            $hasilLabels = [
                'sesuai_standar' => 'Sesuai standar',
                'perlu_perbaikan' => 'Perlu perbaikan',
                'temuan_kritis' => 'Temuan kritis',
            ];
            $hasilBadge = [
                'sesuai_standar' => 'badge-success',
                'perlu_perbaikan' => 'badge-warning',
                'temuan_kritis' => 'badge-error',
            ];
        @endphp
        @if ($laporan->hasilIndikator())
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($laporan->hasilIndikator() as $indikator => $hasil)
                    <div class="border border-border rounded-lg p-3 bg-surface">
                        <div class="flex justify-between items-start mb-1">
                            <span class="text-sm font-medium text-text">{{ $indikator }}</span>
                            <span class="badge {{ $hasilBadge[$hasil] ?? 'badge-info' }} text-[9px] uppercase">{{ $hasilLabels[$hasil] ?? $hasil }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-text-muted italic">Belum ada data hasil pemeriksaan.</p>
        @endif
    </div>

    <!-- Foto Laporan (READ-ONLY, sudah dilengkapi peta + GPS) -->
    <div class="mt-6">
        <p class="text-sm text-text-muted mb-2">Foto Pemeriksaan (dengan Peta & GPS)</p>
        @php
            $photoUrl = $laporan->selfie_photo ? route('admin.laporan.foto', $laporan) : null;
        @endphp
        @if ($photoUrl)
            <div class="rounded-lg border border-border bg-surface p-2 cursor-pointer" @click="openPhoto('{{ $photoUrl }}')">
                <img src="{{ $photoUrl }}" alt="Foto laporan" class="w-full max-h-[420px] object-contain rounded-md" onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22320%22 height=%22240%22><rect width=%22320%22 height=%22240%22 fill=%22%23f3f4f6%22/><text x=%2250%%22 y=%2255%%22 dominant-baseline=%22middle%22 text-anchor=%22middle%22 font-size=%2215%22 font-family=%22sans-serif%22 fill=%22%236b7280%22>Foto tidak tersedia</text></svg>';this.alt='Foto tidak tersedia'">
                <p class="text-[10px] text-text-muted mt-1 text-center">Klik untuk memperbesar</p>
            </div>
        @else
            <p class="text-sm text-text-muted italic">Foto belum diambil pengawas.</p>
        @endif
    </div>

    <div class="mt-6 flex items-center justify-end gap-2">
        <a href="{{ route($indexRoute ?? 'admin.laporan.index') }}" class="btn btn-secondary">Kembali</a>
    </div>

    <!-- Foto Preview Modal (full screen) -->
    <div id="laporanPhotoPreviewModal" class="fixed inset-0 bg-black flex items-center justify-center z-[1000]" x-show="photoPreview" x-cloak @click.self="photoPreview = false" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <button type="button" @click="photoPreview = false" class="absolute top-4 right-4 bg-white/10 text-white p-3 rounded-lg cursor-pointer shadow-lg z-20 backdrop-blur-sm hover:bg-white/20 transition-colors" aria-label="Tutup preview">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
            <span class="sr-only">Tutup preview</span>
        </button>
        <div class="relative w-full h-full flex items-center justify-center p-4">
            <img id="laporanPreviewImage" :src="photoSrc" alt="Preview foto laporan" class="max-w-full max-h-full object-contain">
        </div>
    </div>
    </x-ui::panel>
</div>
@endsection
