@extends('admin.layouts.app', ['pageTitle' => 'Anomali CCTV'])

@section('page_content')
@php $prefix = strtok(Route::currentRouteName(), '.'); @endphp
<div class="space-y-6">
    <x-admin::page-heading eyebrow="Genta · Monitoring CCTV" title="Monitoring CCTV" subtitle="Status perangkat dan pratinjau feed kamera">
        <x-slot:actions>
            <a href="{{ route($prefix.'.cctvs.index') }}" class="btn btn-primary">
                <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-5 7-5"></path></svg>
                Kembali
            </a>
            @if (auth()->user()->isAdmin() || auth()->user()->isPimpinan())
            <a href="{{ route($prefix.'.cctv-anomalies.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="btn btn-primary">
                <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                Excel
            </a>
            <a href="{{ route($prefix.'.cctv-anomalies.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="btn btn-secondary">
                <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                PDF
            </a>
            @endif
            @if (auth()->user()->isAdmin())
            <a href="{{ route($prefix.'.cctv-anomalies.create') }}" class="btn btn-primary">
                <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Buat Laporan
            </a>
            @endif
        </x-slot:actions>
    </x-admin::page-heading>

    {{-- Filters --}}
    <div class="card p-4">
        <form method="GET" class="flex flex-col md:flex-row gap-4">
            <div class="md:w-64">
                <select name="cctv_id" class="select select-bordered">
                    <option value="">Semua CCTV</option>
                    @foreach ($cctvs as $cctv)
                        <option value="{{ $cctv->id }}" {{ request('cctv_id') == $cctv->id ? 'selected' : '' }}>{{ $cctv->display_name }} ({{ $cctv->dapur->nama }})</option>
                    @endforeach
                </select>
            </div>
            <div class="md:w-32">
                <select name="severity" class="select select-bordered">
                    <option value="">Semua Severity</option>
                    <option value="rendah" {{ request('severity') === 'rendah' ? 'selected' : '' }}>Rendah</option>
                    <option value="sedang" {{ request('severity') === 'sedang' ? 'selected' : '' }}>Sedang</option>
                    <option value="tinggi" {{ request('severity') === 'tinggi' ? 'selected' : '' }}>Tinggi</option>
                </select>
            </div>
            <div class="md:w-32">
                <select name="status" class="select select-bordered">
                    <option value="">Semua Status</option>
                    <option value="baru" {{ request('status') === 'baru' ? 'selected' : '' }}>Baru</option>
                    <option value="diproses" {{ request('status') === 'diproses' ? 'selected' : '' }}>Diproses</option>
                    <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
            </div>
            <div class="md:w-48">
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="input input-bordered" placeholder="Tanggal Mulai">
            </div>
            <div class="md:w-48">
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="input input-bordered" placeholder="Tanggal Akhir">
            </div>
            <button type="submit" class="btn btn-secondary whitespace-nowrap">Filter</button>
            <a href="{{ route($prefix.'.cctv-anomalies.index') }}" class="btn btn-secondary whitespace-nowrap">Reset</a>
        </form>
    </div>

    {{-- Anomalies Table --}}
    <x-admin::panel class="overflow-hidden" flush>
        @if ($anomalies->count() > 0)
            <div class="overflow-x-auto">
                <x-admin::table>
                    <x-slot:head>
                        <th>Tanggal</th>
                        <th>CCTV</th>
                        <th>Dapur</th>
                        <th>Area/Kamera</th>
                        <th>Deskripsi</th>
                        <th>Severity</th>
                        <th>Status</th>
                        <th>Dilaporkan</th>
                        <th>Aksi</th>
                    </x-slot:head>
                        @foreach ($anomalies as $anomaly)
                        <tr>
                            <td>{{ $anomaly->created_at->format('d/m/Y H:i') }}</td>
                            <td class="font-medium">{{ $anomaly->cctv->display_name }}</td>
                            <td>{{ $anomaly->cctv->dapur->nama }}</td>
                            <td>{{ $anomaly->cctv->section ?? '-' }} / Cam {{ $anomaly->cctv->camera_number ?? '-' }}</td>
                            <td class="max-w-xs truncate">{{ $anomaly->description }}</td>
                            <td>
                                <span class="badge 
                                    @if($anomaly->severity === 'tinggi') badge-error
                                    @elseif($anomaly->severity === 'sedang') badge-warning
                                    @else badge-secondary @endif">
                                    {{ ucfirst($anomaly->severity) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge 
                                    @if($anomaly->status === 'baru') badge-error
                                    @elseif($anomaly->status === 'diproses') badge-warning
                                    @else badge-success @endif">
                                    {{ ucfirst($anomaly->status) }}
                                </span>
                            </td>
                            <td>{{ $anomaly->admin->name }}</td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route($prefix.'.cctv-anomalies.show', $anomaly) }}" class="text-[var(--color-primary)] hover:underline text-sm">Detail</a>
                                    @if (auth()->user()->isAdmin())
                                    <form action="{{ route($prefix.'.cctv-anomalies.update', $anomaly) }}" method="POST" class="inline" x-data="confirmSubmit">
                                        @csrf
                                        @method('PUT')
                                        <select name="status" @change="confirmStatus('Yakin ubah status?') && $event.target.form.submit()" class="select select-bordered text-xs py-1">
                                            <option value="baru" {{ $anomaly->status === 'baru' ? 'selected' : '' }}>Baru</option>
                                            <option value="diproses" {{ $anomaly->status === 'diproses' ? 'selected' : '' }}>Diproses</option>
                                            <option value="selesai" {{ $anomaly->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                        </select>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
            </x-admin::table>
            </div>
            <div class="px-6 py-4 border-t border-[var(--color-border)]">
                {{ $anomalies->links() }}
            </div>
        @else
            <x-admin::empty-state title="Belum Ada Laporan Anomali" message="Belum ada anomali CCTV yang dilaporkan">
                <x-slot:icon>
                    <svg class="w-16 h-16 mx-auto text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </x-slot:icon>
                @if (auth()->user()->isAdmin())
                <x-slot:action>
                    <a href="{{ route($prefix.'.cctv-anomalies.create') }}" class="btn btn-primary inline-block">Buat Laporan Pertama</a>
                </x-slot:action>
                @endif
            </x-admin::empty-state>
        @endif
    </x-admin::panel>
</div>
@endsection