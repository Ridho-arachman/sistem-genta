@extends('admin.layouts.app', ['pageTitle' => 'Detail Dapur: ' . $dapur->nama])

@section('page_content')
<div class="max-w-7xl mx-auto">
    <x-ui::page-heading eyebrow="Genta · Admin Panel" title="Detail Dapur" subtitle="Informasi detail dapur" />

    <div class="card p-4 sm:p-8">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
            <div class="min-w-0">
                <h2 class="text-xl sm:text-2xl font-bold text-secondary break-words">{{ $dapur->nama }}</h2>
                <p class="text-text-muted mt-1">
                    @if ($dapur->kecamatan && $dapur->kabupaten_kota)
                        {{ $dapur->kecamatan }}, {{ $dapur->kabupaten_kota }}, {{ $dapur->provinsi ?? config('banten.provinsi') }}
                    @else
                        Wilayah tidak diset
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.dapurs.edit', $dapur) }}" class="btn btn-secondary whitespace-nowrap">Edit</a>
                @php $prefix = strtok(Route::currentRouteName(), '.'); @endphp
                <a href="{{ route($prefix.'.dapurs.index') }}" class="btn btn-secondary whitespace-nowrap">Kembali</a>
            </div>
        </div>

        {{-- Assignment Info --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="p-4 bg-surface rounded-lg border border-border">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <h3 class="text-lg font-semibold text-secondary">Pengawas Terassign</h3>
                </div>
                @if ($dapur->pengawas->count() > 0)
                    <div class="flex flex-wrap gap-2">
                        @foreach ($dapur->pengawas as $p)
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium bg-primary/10 text-primary max-w-full flex-wrap break-all">
                                {{ $p->name }}
                                @if ($p->email)
                                    <span class="text-text-muted ml-2">({{ $p->email }})</span>
                                @endif
                            </span>
                        @endforeach
                    </div>
                    <p class="text-xs text-text-muted mt-2">{{ $dapur->pengawas->count() }} pengawas</p>
                @else
                    <p class="text-text-muted">Belum ada pengawas yang diassign</p>
                @endif
            </div>
            <div class="p-4 bg-surface rounded-lg border border-border">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-5 h-5 text-[#22C55E]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    <h3 class="text-lg font-semibold text-secondary">Kepala Dapur</h3>
                </div>
                @if ($dapur->kepalaDapur)
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-[#22C55E15] text-[#166534] grid place-items-center font-bold text-lg">
                            {{ strtoupper($dapur->kepalaDapur->name[0]) }}
                        </div>
                        <div>
                            <p class="font-semibold text-secondary">{{ $dapur->kepalaDapur->name }}</p>
                            <p class="text-sm text-text-muted">{{ $dapur->kepalaDapur->email }}</p>
                        </div>
                    </div>
                @else
                    <p class="text-text-muted">Belum diassign kepala dapur</p>
                @endif
            </div>
        </div>

        {{-- Wilayah --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="p-4 bg-surface rounded-lg border border-border">
                <p class="text-sm text-text-muted">Kabupaten / Kota</p>
                <p class="font-semibold text-secondary">{{ $dapur->kabupaten_kota ?? '-' }}</p>
            </div>
            <div class="p-4 bg-surface rounded-lg border border-border">
                <p class="text-sm text-text-muted">Kecamatan</p>
                <p class="font-semibold text-secondary">{{ $dapur->kecamatan ?? '-' }}</p>
            </div>
            <div class="p-4 bg-surface rounded-lg border border-border">
                <p class="text-sm text-text-muted">Provinsi</p>
                <p class="font-semibold text-secondary">{{ $dapur->provinsi ?? config('banten.provinsi') }}</p>
            </div>
        </div>

        {{-- Basic Info --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="p-4 bg-surface rounded-lg border border-border">
                <p class="text-sm text-text-muted">Alamat Lengkap</p>
                <p class="font-semibold text-secondary">{{ $dapur->alamat ?? '-' }}</p>
            </div>
            <div class="p-4 bg-surface rounded-lg border border-border">
                <p class="text-sm text-text-muted">Jumlah CCTV</p>
                <p class="font-semibold text-secondary">{{ $dapur->cctvs->count() }}</p>
            </div>
        </div>

        {{-- Map Embed --}}
        @if ($dapur->map_embed_url)
        <div class="border-t border-border pt-6 mb-6">
            <h3 class="text-lg font-semibold mb-4">Lokasi di Peta</h3>
            <div class="aspect-video bg-gray-100 rounded-lg overflow-hidden relative">
                <iframe
                    width="100%"
                    height="100%"
                    frameborder="0"
                    class="border-0"
                    src="{{ $dapur->map_embed_url }}"
                    allowfullscreen
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>
        </div>
        @endif

        {{-- CCTV List --}}
        @if ($dapur->cctvs->count() > 0)
        <div class="border-t border-border pt-6">
            <h3 class="text-lg font-semibold mb-4">Daftar CCTV</h3>
            <div class="overflow-x-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Area</th>
                            <th>Cam #</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dapur->cctvs as $cctv)
                        <tr>
                            <td class="font-medium">{{ $cctv->nama }}</td>
                            <td>{{ $cctv->section ?? '-' }}</td>
                            <td>{{ $cctv->camera_number ?? '-' }}</td>
                            <td>
                                <span class="badge 
                                    @if($cctv->status === 'online') badge-success
                                    @elseif($cctv->status === 'offline') badge-error
                                    @else badge-warning @endif">
                                    {{ ucfirst($cctv->status) }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route($prefix.'.cctvs.show', $cctv) }}" class="action-link text-primary hover:underline text-sm">Detail</a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection