@extends('admin.layouts.app', ['pageTitle' => 'Anomali CCTV'])

@section('page_content')
@php $prefix = strtok(Route::currentRouteName(), '.'); @endphp
<x-admin::page-heading eyebrow="Genta · Monitoring CCTV" title="Monitoring CCTV" subtitle="Status perangkat dan pratinjau feed kamera">
    <x-slot:actions>
        <a href="{{ route($prefix.'.cctvs.index') }}" class="btn btn-primary">
            <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-5 7-5"></path></svg>
            Kembali
        </a>
        @if (auth()->user()->isAdmin() || auth()->user()->isPimpinan())
        <div class="dropdown">
            <button class="btn btn-primary dropdown-toggle">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Export</span>
            </button>
            <ul class="dropdown-content z-[50] mt-2 w-52 rounded-box border border-[var(--color-border)] bg-base-100 py-2 shadow-lg">
                <li>
                    <a href="{{ route($prefix.'.cctv-anomalies.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-[var(--color-base-200)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span>Excel</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route($prefix.'.cctv-anomalies.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-[var(--color-base-200)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        <span>PDF</span>
                    </a>
                </li>
            </ul>
        </div>
        @endif
        @if (auth()->user()->isAdmin())
        <a href="{{ route($prefix.'.cctv-anomalies.create') }}" class="btn btn-primary">
            <svg class="w-5 h-5 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Buat Laporan
        </a>
        @endif
    </x-slot:actions>
</x-admin::page-heading>

<x-admin::panel>

    <x-slot:head>
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
            <div class="flex flex-wrap items-center gap-4">
                <h2 class="text-lg font-semibold text-[var(--color-secondary)]">Laporan Anomali CCTV</h2>
                <span class="text-sm text-[var(--color-text-muted)]">{{ $anomalies->total() }} laporan</span>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari CCTV, dapur, atau deskripsi…" class="input input-bordered text-sm w-full sm:w-[240px]">
                <a href="{{ route($prefix.'.cctv-anomalies.index') }}" class="btn btn-secondary whitespace-nowrap">Reset</a>
            </div>
        </div>

        <form method="GET" class="px-4 py-3 border-b border-[var(--color-border)] grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">CCTV</label>
                <select name="cctv_id" class="select select-bordered text-sm w-full" onchange="this.form.submit()">
                    <option value="">Semua CCTV</option>
                    @foreach ($cctvs as $cctv)
                        <option value="{{ $cctv->id }}" {{ request('cctv_id') == $cctv->id ? 'selected' : '' }}>{{ $cctv->display_name }} ({{ $cctv->dapur->nama }})</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Kabupaten / Kota</label>
                <select name="kabupaten_kota" class="select select-bordered text-sm w-full" onchange="this.form.submit()">
                    <option value="">Semua Kabupaten/Kota</option>
                    @foreach ($kabupatenKotas as $kab)
                        <option value="{{ $kab }}" {{ request('kabupaten_kota') == $kab ? 'selected' : '' }}>{{ $kab }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Kecamatan</label>
                <select name="kecamatan" class="select select-bordered text-sm w-full" onchange="this.form.submit()">
                    <option value="">Semua Kecamatan</option>
                    @foreach (config('banten.kecamatan') ?? [] as $kab => $kecamatans)
                        @if (request('kabupaten_kota') == $kab || $loop->first)
                            @foreach ($kecamatans as $kec)
                                <option value="{{ $kec }}" {{ request('kecamatan') == $kec ? 'selected' : '' }}>{{ $kec }}</option>
                            @endforeach
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Tanggal Mulai</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="input input-bordered text-sm w-full" onchange="this.form.submit()">
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Tanggal Akhir</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="input input-bordered text-sm w-full" onchange="this.form.submit()">
            </div>
        </form>
    </x-slot:head>

    <div class="px-4 py-4">
        @if ($anomalies->count() > 0)
            <div class="overflow-x-auto">
                <x-admin::table>
                    <x-slot:head>
                        <th>Tanggal</th>
                        <th>CCTV</th>
                        <th>Dapur</th>
                        <th>Area/Kamera</th>
                        <th>Deskripsi</th>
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
                            <td>{{ $anomaly->admin->name }}</td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route($prefix.'.cctv-anomalies.show', $anomaly) }}" class="text-[var(--color-primary)] hover:underline text-sm">Detail</a>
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
    </div>

</x-admin::panel>
@endsection
