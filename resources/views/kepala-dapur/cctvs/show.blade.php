@extends('kepala-dapur.layouts.app', ['pageTitle' => 'Detail CCTV: ' . $cctv->display_name])

@section('page_content')
<x-kepala-dapur::page-heading title="Detail CCTV" subtitle="Informasi dan pratinjau kamera CCTV">
    <x-slot:actions>
        <a href="{{ route('kepala-dapur.cctvs.index') }}" class="btn btn-secondary">Kembali</a>
    </x-slot:actions>
</x-kepala-dapur::page-heading>

<x-kepala-dapur::panel>
    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-2xl font-bold text-[var(--color-secondary)]">{{ $cctv->display_name }}</h2>
            <p class="text-[var(--color-text-muted)] mt-1">{{ $cctv->dapur->nama }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="p-4 bg-[var(--color-surface)] rounded-lg">
            <p class="text-sm text-[var(--color-text-muted)]">Dapur</p>
            <p class="font-semibold text-[var(--color-secondary)]">{{ $cctv->dapur->nama }}</p>
        </div>
        <div class="p-4 bg-[var(--color-surface)] rounded-lg">
            <p class="text-sm text-[var(--color-text-muted)]">Area / Section</p>
            <p class="font-semibold text-[var(--color-secondary)]">{{ $cctv->section ?? '-' }}</p>
        </div>
        <div class="p-4 bg-[var(--color-surface)] rounded-lg">
            <p class="text-sm text-[var(--color-text-muted)]">Nomor Kamera</p>
            <p class="font-semibold text-[var(--color-secondary)]">{{ $cctv->camera_number ?? '-' }}</p>
        </div>
        <div class="p-4 bg-[var(--color-surface)] rounded-lg">
            <p class="text-sm text-[var(--color-text-muted)]">Status</p>
            <p class="font-semibold text-[var(--color-secondary)]">
                <span class="badge
                    @if($cctv->status === 'online') badge-success
                    @elseif($cctv->status === 'offline') badge-error
                    @else badge-warning @endif">
                    {{ ucfirst($cctv->status) }}
                </span>
            </p>
            <p class="text-xs text-[var(--color-text-muted)] mt-1">
                {{ $cctv->last_checked_at ? 'Dicek '.$cctv->last_checked_at->diffForHumans() : 'Belum pernah dicek otomatis' }}
            </p>
        </div>
        <div class="p-4 bg-[var(--color-surface)] rounded-lg">
            <p class="text-sm text-[var(--color-text-muted)]">RTSP URL</p>
            {{-- Token/query RTSP dimask supaya tidak terekspos di halaman publik admin. --}}
            <p class="font-semibold text-[var(--color-secondary)] font-mono text-sm truncate">{{ $cctv->rtsp_url ? preg_replace('/([?&]token=)[^&\s]+/', '$1••••', $cctv->rtsp_url) : '-' }}</p>
        </div>
        <div class="p-4 bg-[var(--color-surface)] rounded-lg">
            <p class="text-sm text-[var(--color-text-muted)]">HLS URL</p>
            <p class="font-semibold text-[var(--color-secondary)] font-mono text-sm truncate">{{ $cctv->stream_url ?? '-' }}</p>
        </div>
        <div class="p-4 bg-[var(--color-surface)] rounded-lg">
            <p class="text-sm text-[var(--color-text-muted)]">Dibuat</p>
            <p class="font-semibold text-[var(--color-secondary)]">{{ $cctv->created_at->format('d/m/Y H:i') }}</p>
        </div>
    </div>

    {{-- Streaming Preview --}}
    @if ($cctv->stream_url)
    <div class="border-t border-[var(--color-border)] pt-6">
        <h3 class="text-lg font-semibold mb-4">Preview Streaming (HLS)</h3>
        <div class="aspect-video bg-black rounded-lg overflow-hidden" x-data="cctvPlayer(@js($cctv->stream_url), true, 'offline', @js($cctv->web_rtc_url))">
            <video controls autoplay muted playsinline class="block h-full w-full object-cover" crossorigin="anonymous"></video>
        </div>
    </div>
    @endif
</x-kepala-dapur::panel>

@endsection
