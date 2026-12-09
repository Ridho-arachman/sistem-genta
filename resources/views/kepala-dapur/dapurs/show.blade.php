@extends('kepala-dapur.layouts.app', ['pageTitle' => 'Detail Dapur: ' . $dapur->nama])

@section('page_content')
<x-kepala-dapur::page-heading :title="$dapur->nama" :subtitle="$dapur->wilayah ?? 'Wilayah tidak diset'">
    <x-slot:actions>
        <a href="{{ route('kepala-dapur.dashboard') }}" class="btn btn-secondary">Kembali ke Beranda</a>
    </x-slot:actions>
</x-kepala-dapur::page-heading>

<x-kepala-dapur::panel>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <div class="p-4 bg-[var(--color-surface)] rounded-lg">
            <p class="text-sm text-[var(--color-text-muted)]">Alamat</p>
            <p class="font-semibold text-[var(--color-secondary)]">{{ $dapur->alamat ?? '-' }}</p>
        </div>
        <div class="p-4 bg-[var(--color-surface)] rounded-lg">
            <p class="text-sm text-[var(--color-text-muted)]">Kepala Dapur</p>
            @if ($dapur->kepalaDapur)
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-[#22C55E15] text-[#166534] grid place-items-center font-bold text-lg">
                        {{ strtoupper($dapur->kepalaDapur->name[0]) }}
                    </div>
                    <div>
                        <p class="font-semibold text-[var(--color-secondary)]">{{ $dapur->kepalaDapur->name }}</p>
                        @if ($dapur->kepalaDapur->email)
                            <p class="text-sm text-[var(--color-text-muted)]">{{ $dapur->kepalaDapur->email }}</p>
                        @endif
                    </div>
                </div>
            @else
                <p class="text-[var(--color-text-muted)]">Belum diassign kepala dapur</p>
            @endif
        </div>
    </div>

    {{-- Wilayah --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="p-4 bg-[var(--color-surface)] rounded-lg border border-[var(--color-border)]">
            <p class="text-sm text-[var(--color-text-muted)]">Provinsi</p>
            <p class="font-semibold text-[var(--color-secondary)]">{{ $dapur->provinsi ?? '-' }}</p>
        </div>
        <div class="p-4 bg-[var(--color-surface)] rounded-lg border border-[var(--color-border)]">
            <p class="text-sm text-[var(--color-text-muted)]">Kabupaten / Kota</p>
            <p class="font-semibold text-[var(--color-secondary)]">{{ $dapur->kabupaten_kota ?? '-' }}</p>
        </div>
        <div class="p-4 bg-[var(--color-surface)] rounded-lg border border-[var(--color-border)]">
            <p class="text-sm text-[var(--color-text-muted)]">Kecamatan</p>
            <p class="font-semibold text-[var(--color-secondary)]">{{ $dapur->kecamatan ?? '-' }}</p>
        </div>
    </div>

    {{-- Pengawas Terassign --}}
    <div class="border-t border-[var(--color-border)] pt-6">
        <div class="flex items-center gap-2 mb-3">
            <svg class="w-5 h-5 text-[var(--color-primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
            <h3 class="text-lg font-semibold text-[var(--color-secondary)]">Pengawas Terassign</h3>
        </div>
        @if ($dapur->pengawas->count() > 0)
            <div class="flex flex-wrap gap-2">
                @foreach ($dapur->pengawas as $p)
                    <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                        {{ $p->name }}
                        @if ($p->email)
                            <span class="text-[var(--color-text-muted)] ml-2">({{ $p->email }})</span>
                        @endif
                    </span>
                @endforeach
            </div>
        @else
            <p class="text-[var(--color-text-muted)]">Belum ada pengawas yang diassign</p>
        @endif
    </div>

    {{-- CCTV --}}
    <div class="border-t border-[var(--color-border)] pt-6">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-[var(--color-primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 3h4c0.736 0 1.293 0.148 1.797 0.394l1.849 0.824c0.829 0.37 1.248 0.578 1.248 1.584v4.832c0 1.006-0.419 1.214-1.248 1.584l-1.849 0.824c-0.504 0.246-1.061 0.394-1.797 0.394h-4c-0.736 0-1.293-0.148-1.797-0.394l-1.849-0.824c-0.829-0.37-1.248-0.578-1.248-1.584v-4.832c0-1.006 0.419-1.214 1.248-1.584l1.849-0.824c0.504-0.246 1.061-0.394 1.797-0.394zm-1 2c-0.244 0-0.41 0.02-0.567 0.044l-1.691 0.244c-0.791 0.114-1.396 0.265-1.873 0.52l-1.133 0.594c-0.662 0.347-1.176 0.583-1.176 0.988v2.5c0 0.404 0.514 0.641 1.176 0.988l1.133 0.594c0.478 0.254 1.082 0.406 1.873 0.52l1.691 0.244c0.157 0.024 0.323 0.044 0.567 0.044h0.014c0.314 0 0.614-0.02 0.897-0.062l1.527-0.219c0.887-0.127 1.646-0.35 2.237-0.655l0.447-0.233c0.744-0.387 1.191-0.627 1.208-1.101l0.014-0.415c0-0.638-0.688-0.97-1.433-1.084l-1.721-0.249c-0.824-0.12-1.463-0.227-1.954-0.349l-1.17-0.292c-0.74-0.185-1.406-0.304-2.011-0.373l-0.604-0.069c-0.606-0.069-1.23-0.108-1.859-0.108s-1.253 0.04-1.859 0.108l-0.604 0.069c-0.606 0.069-1.272 0.188-2.011 0.373l-1.17 0.292c-0.491 0.122-1.13 0.229-1.954 0.349l-1.721 0.249c-0.745 0.114-1.433 0.446-1.433 1.084l0.014 0.415c0.017 0.474 0.464 0.714 1.208 1.101l0.447 0.233c0.591 0.305 1.35 0.528 2.237 0.655l1.527 0.219c0.283 0.042 0.583 0.062 0.897 0.062z"></path></svg>
                <h3 class="text-lg font-semibold text-[var(--color-secondary)]">Kamera CCTV</h3>
            </div>
        </div>
        @if ($dapur->cctvs->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($dapur->cctvs as $cctv)
                    <div class="bg-white border border-[var(--color-border)] rounded-[14px] p-[18px]">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-semibold uppercase text-[var(--color-text-muted)]">CAM-{{ str_pad($cctv->camera_number ?? 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold whitespace-nowrap"
                                  :class="{'bg-green-50 text-green-700': '{{ $cctv->status }}' === 'online', 'bg-red-50 text-red-700': '{{ $cctv->status }}' === 'offline', 'bg-yellow-50 text-yellow-700': '{{ $cctv->status }}' !== 'online' && '{{ $cctv->status }}' !== 'offline'}">
                                {{ ucfirst($cctv->status) }}
                            </span>
                        </div>
                        <p class="font-semibold text-[var(--color-secondary)] text-sm mb-1">{{ $cctv->nama }}</p>
                        @if ($cctv->section)
                            <p class="text-xs text-[var(--color-text-muted)] mb-1">{{ $cctv->section }}</p>
                        @endif
                        <p class="text-sm text-[var(--color-text-muted)] mb-3">{{ $cctv->stream_url ?? '-' }}</p>
                        <a href="{{ route('kepala-dapur.cctvs.show', $cctv) }}" class="btn btn-sm btn-secondary w-full">Lihat Detail</a>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-8">
                <svg class="w-12 h-12 mx-auto text-[var(--color-text-muted)] mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 3h4c0.736 0 1.293 0.148 1.797 0.394l1.849 0.824c0.829 0.37 1.248 0.578 1.248 1.584v4.832c0 1.006-0.419 1.214-1.248 1.584l-1.849 0.824c-0.504 0.246-1.061 0.394-1.797 0.394h-4c-0.736 0-1.293-0.148-1.797-0.394l-1.849-0.824c-0.829-0.37-1.248-0.578-1.248-1.584v-4.832c0-1.006 0.419-1.214 1.248-1.584l1.849-0.824c0.504-0.246 1.061-0.394 1.797-0.394zm-1 2c-0.244 0-0.41 0.02-0.567 0.044l-1.691 0.244c-0.791 0.114-1.396 0.265-1.873 0.52l-1.133 0.594c-0.662 0.347-1.176 0.583-1.176 0.988v2.5c0 0.404 0.514 0.641 1.176 0.988l1.133 0.594c0.478 0.254 1.082 0.406 1.873 0.52l1.691 0.244c0.157 0.024 0.323 0.044 0.567 0.044h0.014c0.314 0 0.614-0.02 0.897-0.062l1.527-0.219c0.887-0.127 1.646-0.35 2.237-0.655l0.447-0.233c0.744-0.387 1.191-0.627 1.208-1.101l0.014-0.415c0-0.638-0.688-0.97-1.433-1.084l-1.721-0.249c-0.824-0.12-1.463-0.227-1.954-0.349l-1.17-0.292c-0.74-0.185-1.406-0.304-2.011-0.373l-0.604-0.069c-0.606-0.069-1.23-0.108-1.859-0.108s-1.253 0.04-1.859 0.108l-0.604 0.069c-0.606 0.069-1.272 0.188-2.011 0.373l-1.17 0.292c-0.491 0.122-1.13 0.229-1.954 0.349l-1.721 0.249c-0.745 0.114-1.433 0.446-1.433 1.084l0.014 0.415c0.017 0.474 0.464 0.714 1.208 1.101z"></path></svg>
                <p class="text-[var(--color-text-muted)]">Belum ada CCTV terdaftar di dapur ini.</p>
            </div>
        @endif
    </div>
</x-kepala-dapur::panel>

@endsection
