@extends('pengawas.layouts.app', ['pageTitle' => 'Inspeksi Dapur'])

@section('page_content')
<x-ui::page-heading variant="kompak" eyebrow="Genta · Pengawasan MBG"
    title="Form Inspeksi Dapur"
    subtitle="Isi formulir pemeriksaan dapur (1 foto dilengkapi peta + GPS)" />

<div x-data="inspeksiForm" @keydown.escape.window="closePreview()">
    {{-- Loading Overlay --}}
    <div x-show="loading" x-cloak class="fixed inset-0 bg-black/60 flex items-center justify-center z-[9999]">
        <div class="bg-surface p-6 rounded-2xl shadow-2xl flex flex-col items-center gap-4">
            <div class="loading loading-spinner loading-lg text-primary" aria-hidden="true"></div>
            <p class="text-text font-medium">Memproses foto…</p>
            <p class="text-xs text-text-muted">Harap tunggu, GPS dan peta sedang dimuat</p>
        </div>
    </div>

    <div class="card border border-border bg-base-100 max-w-[720px]">
        <div class="card-body">
            <form novalidate method="POST" action="{{ route('pengawas.laporan.store') }}" id="laporanForm" x-ref="form" @submit.prevent="submit()" class="space-y-6">
                @csrf

                {{-- Status laporan (default diperiksa) --}}
                <input type="hidden" name="status" value="diperiksa">

                {{-- Pilih Dapur --}}
                <div @change="errors.dapur = ''">
                    <x-pengawas::dapur-select :dapurs="$dapurs ?? collect()" :selected-dapur-id="$selectedDapurId ?? null" />
                    <span x-show="errors.dapur" x-text="errors.dapur" class="text-red-600 text-sm mt-1"></span>
                </div>

                {{-- Satu card untuk semua indikator (hasil dropdown saja, foto di bawah) --}}
                <div class="card p-4 bg-surface/50 space-y-6">
                    @foreach (['Kebersihan dan sanitasi', 'Penyimpanan bahan', 'Proses pengolahan', 'Distribusi makanan', 'Peralatan dan fasilitas'] as $i => $indikator)
                        <div @change="errors.hasil[{{ $i }}] = ''">
                            <x-pengawas::hasil-indikator :nama-indikator="$indikator" />
                            <span x-show="errors.hasil[{{ $i }}]" x-text="errors.hasil[{{ $i }}]" class="text-red-600 text-sm mt-1"></span>
                        </div>
                    @endforeach
                    @error('hasil')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Foto tunggal (Selfie/Foto Utama) --}}
                <x-pengawas::foto-upload />
                <span x-show="errors.foto" x-text="errors.foto" class="text-red-600 text-sm mt-1"></span>

                {{-- Error GPS --}}
                <span x-show="errors.gps" x-text="errors.gps" class="text-red-600 text-sm mt-1"></span>

                {{-- Hidden inputs for photo data (base64, mentah tanpa watermark) and GPS --}}
                <input type="hidden" name="selfie_photo" :value="photo?.dataUrl || ''">
                <input type="hidden" name="latitude" :value="photo?.lat || ''">
                <input type="hidden" name="longitude" :value="photo?.lng || ''">
                <input type="hidden" name="gps_accuracy" :value="photo?.accuracy || ''">
                <input type="hidden" name="gps_captured_at" :value="photo?.capturedAt || ''">
                <input type="hidden" name="is_mock_location" :value="photo?.mocked ? '1' : '0'">

                {{-- Error untuk foto dan GPS (validasi server) --}}
                @error('selfie_photo')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('latitude')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('longitude')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror

                {{-- Catatan Pengawas --}}
                <div @change="errors.catatan = ''">
                    <x-pengawas::catatan-input />
                    <span x-show="errors.catatan" x-text="errors.catatan" class="text-red-600 text-sm mt-1"></span>
                </div>

                {{-- Submit --}}
                <div class="flex gap-3 justify-end pt-4 border-t border-border">
                    <button type="submit" class="btn btn-primary" :disabled="submitting">
                        <span x-show="!submitting">Kirim Laporan</span>
                        <span x-show="submitting" x-cloak class="flex items-center gap-2">
                            <span class="loading loading-spinner loading-sm" aria-hidden="true"></span>
                            Memproses…
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Photo Preview Modal --}}
    <div x-show="previewOpen" x-cloak class="fixed inset-0 bg-black/80 flex items-center justify-center z-[1000]" @click.self="closePreview()">
        <div class="relative max-w-4xl max-h-[90vh] w-full mx-4">
            <button type="button" @click="closePreview()" class="absolute -top-12 right-0 bg-surface text-text p-2 rounded-full cursor-pointer shadow-lg z-10" aria-label="Tutup preview">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
            <div class="bg-background rounded-lg overflow-hidden w-full max-h-[70vh]">
                <img :src="photo?.dataUrl" alt="Preview foto" class="w-full max-h-[70vh] object-contain">
                <div class="p-4 border-t border-border">
                    <p class="text-sm text-text-muted" x-text="previewGps" aria-live="polite"></p>
                </div>
                <div x-show="previewHasGps" class="h-[220px] w-full border-t border-border">
                    <div id="previewMap" class="h-full w-full" role="region" aria-label="Peta lokasi pengambilan foto"></div>
                </div>
                <div x-show="!previewHasGps" class="p-4 text-sm text-text-muted border-t border-border" aria-live="polite">
                    Peta tidak tersedia — GPS belum di-fix.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
