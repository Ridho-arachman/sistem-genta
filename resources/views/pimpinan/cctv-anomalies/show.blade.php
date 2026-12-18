@extends('pimpinan.layouts.app', ['pageTitle' => 'Detail Anomali: ' . $anomaly->cctv->display_name])

@section('page_content')
@php $prefix = strtok(Route::currentRouteName(), '.'); @endphp
<div class="w-full">
    <x-ui::page-heading eyebrow="Genta · Admin Panel" title="Detail Anomali CCTV" subtitle="{{ $anomaly->cctv->display_name }} - {{ $anomaly->cctv->dapur->nama }}">
        <x-slot:actions>
            <a href="{{ route($prefix.'.cctv-anomalies.index') }}" class="btn btn-secondary">Kembali</a>
        </x-slot:actions>
    </x-ui::page-heading>

    <x-ui::panel title="Informasi Anomali" icon="warning">

        <div class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="p-4 bg-surface rounded-lg">
                    <p class="text-sm text-text-muted">CCTV</p>
                    <p class="font-semibold text-secondary">{{ $anomaly->cctv->display_name }}</p>
                </div>
                <div class="p-4 bg-surface rounded-lg">
                    <p class="text-sm text-text-muted">Dapur</p>
                    <p class="font-semibold text-secondary">{{ $anomaly->cctv->dapur->nama }}</p>
                </div>
                <div class="p-4 bg-surface rounded-lg">
                    <p class="text-sm text-text-muted">Area / Kamera</p>
                    <p class="font-semibold text-secondary">{{ $anomaly->cctv->section ?? '-' }} / Cam {{ $anomaly->cctv->camera_number ?? '-' }}</p>
                </div>
                <div class="p-4 bg-surface rounded-lg">
                    <p class="text-sm text-text-muted">Dilaporkan Oleh</p>
                    <p class="font-semibold text-secondary">{{ $anomaly->admin?->name ?? 'Sistem (otomatis)' }}</p>
                </div>
                <div class="p-4 bg-surface rounded-lg">
                    <p class="text-sm text-text-muted">Tanggal Laporan</p>
                    <p class="font-semibold text-secondary">{{ $anomaly->created_at->format('d/m/Y H:i') }}</p>
                </div>
                <div class="p-4 bg-surface rounded-lg">
                    <p class="text-sm text-text-muted">Terakhir Diupdate</p>
                    <p class="font-semibold text-secondary">{{ $anomaly->updated_at->format('d/m/Y H:i') }}</p>
                </div>
            </div>

            <div class="p-4 bg-surface rounded-lg">
                <p class="text-sm text-text-muted mb-2">Deskripsi Anomali</p>
                <p class="text-secondary whitespace-pre-wrap">{{ $anomaly->description }}</p>
            </div>

        </div>
    </x-ui::panel>
</div>
@endsection
