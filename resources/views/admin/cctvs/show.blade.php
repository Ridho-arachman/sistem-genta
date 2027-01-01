@extends('admin.layouts.app', ['pageTitle' => 'Detail CCTV: ' . $cctv->display_name])

@section('page_content')

<x-ui::page-heading eyebrow="Genta · Admin Panel" title="Detail CCTV" subtitle="Informasi dan pratinjau kamera CCTV" />

    <div class="card p-4 sm:p-8">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 mb-6">
            <div class="min-w-0">
                <h2 class="text-xl sm:text-2xl font-bold text-secondary break-words">{{ $cctv->display_name }}</h2>
                <p class="text-text-muted mt-1">{{ $cctv->dapur->nama }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.cctvs.edit', $cctv) }}" class="btn btn-secondary whitespace-nowrap">Edit</a>
                <a href="{{ route('admin.cctv-anomalies.create') }}?cctv_id={{ $cctv->id }}" class="btn btn-secondary flex items-center gap-2 whitespace-nowrap">
                    <span>!</span>
                    <span>Laporkan Anomali</span>
                </a>
                @php $backRoute = 'admin.cctvs.index'; @endphp
                <a href="{{ route($backRoute) }}" class="btn btn-secondary whitespace-nowrap">Kembali</a>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="p-4 bg-surface rounded-lg">
                <p class="text-sm text-text-muted">Dapur</p>
                <p class="font-semibold text-secondary">{{ $cctv->dapur->nama }}</p>
            </div>
            <div class="p-4 bg-surface rounded-lg">
                <p class="text-sm text-text-muted">Area / Section</p>
                <p class="font-semibold text-secondary">{{ $cctv->section ?? '-' }}</p>
            </div>
            <div class="p-4 bg-surface rounded-lg">
                <p class="text-sm text-text-muted">Nomor Kamera</p>
                <p class="font-semibold text-secondary">{{ $cctv->camera_number ?? '-' }}</p>
            </div>
            <div class="p-4 bg-surface rounded-lg">
                <p class="text-sm text-text-muted">Status</p>
                <p class="font-semibold text-secondary">
                    <span class="badge 
                        @if($cctv->status === 'online') badge-success
                        @elseif($cctv->status === 'offline') badge-error
                        @else badge-warning @endif">
                        {{ ucfirst($cctv->status) }}
                    </span>
                </p>
                <p class="text-xs text-text-muted mt-1">
                    {{ $cctv->last_checked_at ? 'Dicek '.$cctv->last_checked_at->diffForHumans() : 'Belum pernah dicek otomatis' }}
                </p>
            </div>
            <div class="p-4 bg-surface rounded-lg">
                <p class="text-sm text-text-muted">RTSP URL</p>
                {{-- Token/query RTSP dimask supaya tidak terekspos di halaman publik admin. --}}
                <p class="font-semibold text-secondary font-mono text-sm truncate">{{ $cctv->rtsp_url ? preg_replace('#(rtsp[s]?://)([^:@/]+):([^@/]+)@#i', '$1$2:••••@', preg_replace('/([?&]token=)[^&\s]+/', '$1••••', $cctv->rtsp_url)) : '-' }}</p>
            </div>
            <div class="p-4 bg-surface rounded-lg">
                <p class="text-sm text-text-muted">HLS URL</p>
                <p class="font-semibold text-secondary font-mono text-sm truncate">{{ $cctv->stream_url ?? '-' }}</p>
            </div>
            <div class="p-4 bg-surface rounded-lg">
                <p class="text-sm text-text-muted">Dibuat</p>
                <p class="font-semibold text-secondary">{{ $cctv->created_at->format('d/m/Y H:i') }}</p>
            </div>
        </div>

        {{-- Streaming Preview --}}
        @if ($cctv->stream_url)
        <div class="border-t border-border pt-6">
            <h3 class="text-lg font-semibold mb-4">Preview Streaming (HLS)</h3>
            <div class="aspect-video bg-black rounded-lg overflow-hidden" x-data="cctvPlayer(@js($cctv->stream_url), true, 'offline', @js($cctv->web_rtc_url))">
                <video controls autoplay muted playsinline class="block h-full w-full object-cover" crossorigin="anonymous"></video>
            </div>
        </div>
        @endif

        {{-- Anomaly History --}}
        @if ($cctv->anomalyReports->count() > 0)
        <div class="border-t border-border pt-6 mt-6">
            <h3 class="text-lg font-semibold mb-4">Riwayat Anomali</h3>
            <div class="overflow-x-auto">
                <table class="table w-full">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Deskripsi</th>
                            <th>Dilaporkan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cctv->anomalyReports as $anomaly)
                        <tr>
                            <td>{{ $anomaly->created_at->format('d/m/Y H:i') }}</td>
                            <td class="max-w-xs truncate">{{ $anomaly->description }}</td>
                            <td>{{ $anomaly->admin?->name ?? 'Sistem (otomatis)' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

@endsection