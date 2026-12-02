@extends('admin.layouts.app', ['pageTitle' => 'Dashboard Admin'])

@section('page_content')
@push('styles')
<style>
    .chart-draw { animation: chartDraw 1.1s ease-out both; }
    .chart-fade { animation: chartFade 0.7s ease-out both; }
    @keyframes chartDraw {
        from { stroke-dasharray: 900; stroke-dashoffset: 900; }
        to { stroke-dasharray: 900; stroke-dashoffset: 0; }
    }
    @keyframes chartFade {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        .chart-draw, .chart-fade { animation: none !important; }
    }
</style>
@endpush

<x-admin::page-heading title="Dashboard Admin" subtitle="Ringkasan kondisi sistem dan pengawasan">
    <x-slot:actions>
        <a href="{{ route('admin.dapurs.create') }}" class="btn btn-primary">
            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Tambah Dapur</span>
        </a>
        <a href="{{ route('admin.users.create') }}" class="btn btn-secondary">
            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            <span>Tambah User</span>
        </a>
    </x-slot:actions>
</x-admin::page-heading>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <x-admin::stat-card label="Total Dapur" :value="$stats['total_dapur']" note="Lokasi terdaftar dalam sistem" icon="⌂" />
    <x-admin::stat-card label="Kamera Online" :value="$stats['cctv_online'] . '/' . $stats['total_cctv']" icon="▣" value-class="text-green-800"
        :note="$stats['total_cctv'] > 0 ? number_format($stats['cctv_online'] / $stats['total_cctv'] * 100, 1, ',', '.') . '% status konektivitas' : '0% status konektivitas'" />
    <x-admin::stat-card label="Laporan Hari Ini" :value="$stats['laporan_hari_ini']" icon="▤" icon-class="bg-blue-100 text-blue-800"
        :note="$stats['laporan_hari_ini_selesai'] . ' selesai · ' . ($stats['laporan_hari_ini'] - $stats['laporan_hari_ini_selesai']) . ' perlu tindak lanjut'" />
    <x-admin::stat-card label="Temuan Terbuka" :value="$stats['anomaly_reports_open']" note="Perlu ditinjau oleh admin" icon="⚑" value-class="text-red-800" icon-class="bg-red-100 text-red-800" />
</div>

<div class="mb-4">
    <x-admin::panel title="Aktivitas Laporan & Status CCTV" subtitle="Tren mingguan dan komposisi perangkat" :divider="false">
        <div class="grid gap-4 md:grid-cols-2">
            {{-- Area chart: laporan 7 hari terakhir --}}
            <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-2xl p-5 min-h-[250px] flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-[var(--color-secondary)]">Laporan Mingguan</h3>
                        <p class="text-[10px] text-[var(--color-text-muted)] leading-none">Jumlah laporan inspeksi 7 hari terakhir</p>
                    </div>
                    <span class="text-xs font-bold text-[var(--color-secondary)] px-2 py-1 rounded bg-[var(--color-primary)]/10 text-[var(--color-primary)]">
                        {{ array_sum($chartLaporan) }} laporan
                    </span>
                </div>
                <div class="flex-1 relative">
                    @php
                        $maxLaporan = max(array_merge(array_values($chartLaporan), [1]));
                        $dates = array_keys($chartLaporan);
                        $values = array_values($chartLaporan);
                        $n = count($dates);
                        $px = 38; $pyBottom = 108; $pyTop = 20;
                        $pw = 292;
                        $xs = []; $ys = [];
                        for ($i = 0; $i < $n; $i++) {
                            $xs[$i] = $px + ($i / ($n - 1)) * $pw;
                            $ys[$i] = $pyBottom - ($values[$i] / $maxLaporan) * ($pyBottom - $pyTop);
                        }
                        $linePath = '';
                        for ($i = 0; $i < $n; $i++) {
                            if ($i === 0) {
                                $linePath .= "M " . number_format($xs[$i], 1) . " " . number_format($ys[$i], 1);
                            } else {
                                $dx = $xs[$i] - $xs[$i - 1];
                                $linePath .= " C " . number_format($xs[$i - 1] + $dx / 3, 1) . " " . number_format($ys[$i - 1], 1) . " " .
                                    number_format($xs[$i] - $dx / 3, 1) . " " . number_format($ys[$i], 1) . " " .
                                    number_format($xs[$i], 1) . " " . number_format($ys[$i], 1);
                            }
                        }
                        $fillPath = $linePath . " L " . number_format($xs[$n - 1], 1) . " " . $pyBottom . " L " . number_format($xs[0], 1) . " " . $pyBottom . " Z";
                        $ticks = array_unique([0, (int) floor($maxLaporan / 2), $maxLaporan]);
                        sort($ticks);
                    @endphp
                    <svg class="w-full h-[110px] text-[var(--color-primary)]" viewBox="0 0 352 140" preserveAspectRatio="none">
                        <defs>
                            <linearGradient id="gradLaporan" x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stop-color="currentColor" stop-opacity="0.4"/>
                                <stop offset="100%" stop-color="currentColor" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <path d="M {{ $px }} {{ $pyBottom }} H {{ $px + $pw }}" stroke="var(--color-border)" stroke-width="1" stroke-dasharray="4" fill="none"/>
                        @foreach ($ticks as $tick)
                            @if ($tick > 0)
                                @php
                                    $ty = $pyBottom - ($tick / $maxLaporan) * ($pyBottom - $pyTop);
                                @endphp
                                <path d="M {{ $px }} {{ number_format($ty, 1) }} H {{ $px + $pw }}" stroke="var(--color-border)" stroke-width="3" stroke-dasharray="6" fill="none"/>
                            @endif
                            <text x="{{ number_format($px - 6, 1) }}" y="{{ number_format($pyBottom - ($tick / $maxLaporan) * ($pyBottom - $pyTop) + 3, 1) }}" text-anchor="end" font-size="9" fill="var(--color-text-muted)">{{ $tick }}</text>
                        @endforeach
                        <path d="{{ $fillPath }}" fill="url(#gradLaporan)" class="chart-fade"/>
                        <path d="{{ $linePath }}" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="chart-draw"/>
                        @foreach ($dates as $i => $tgl)
                            <circle cx="{{ number_format($xs[$i], 1) }}" cy="{{ number_format($ys[$i], 1) }}" r="3" fill="#fff" stroke="currentColor" stroke-width="2" class="hover:r-4 transition-r" title="{{ $values[$i] }} laporan"/>
                        @endforeach
                    </svg>
                    <div class="mt-2 flex justify-between text-[10px] text-[var(--color-text-muted)] leading-none">
                        @foreach ($dates as $tgl => $jumlah)
                            <span class="text-center w-full">{{ \Carbon\Carbon::parse($tgl)->format('d M') }}</span>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Donut chart: CCTV status --}}
            <div class="bg-[var(--color-surface)] border border-[var(--color-border)] rounded-2xl p-5 min-h-[250px] flex flex-col">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-[var(--color-secondary)]">Status CCTV</h3>
                        <p class="text-[10px] text-[var(--color-text-muted)] leading-none">Komposisi perangkat menurut status</p>
                    </div>
                    <span class="text-xs font-bold text-[var(--color-secondary)] px-2 py-1 rounded bg-[var(--color-secondary)]/10 text-[var(--color-secondary)]">
                        {{ array_sum($chartCctv) }} kamera
                    </span>
                </div>
                <div class="flex-1 flex flex-col md:flex-row items-center justify-center gap-4">
                    <div class="relative w-[150px] h-[150px]">
                        @php
                            $statuses = [
                                'online' => ['label' => 'Online', 'color' => '#22c55e'],
                                'offline' => ['label' => 'Offline', 'color' => '#ef4444'],
                                'maintenance' => ['label' => 'Maintenance', 'color' => '#f59e0b'],
                            ];
                            $totalCctv = array_sum($chartCctv);
                            $circumference = 2 * M_PI * 50;
                            $angle = -90;
                        @endphp
                        <svg class="w-full h-full" viewBox="0 0 140 140">
                            <circle cx="70" cy="70" r="50" stroke="var(--color-border)" stroke-width="10" fill="none"/>
                            @foreach ($statuses as $key => $s)
                                @php
                                    $pct = $totalCctv > 0 ? ($chartCctv[$key] / $totalCctv) * 100 : 0;
                                    $sweep = $totalCctv > 0 ? ($chartCctv[$key] / $totalCctv) * 360 : 0;
                                    $dash = $sweep > 0 ? number_format($circumference * ($sweep / 360), 2) . " " . number_format($circumference, 2) : "0 " . number_format($circumference, 2);
                                    $offset = $totalCctv > 0 ? number_format($circumference * (1 - ($angle + 90) / 360), 2) : 0;
                                    $angle += $sweep;
                                @endphp
                                <circle cx="70" cy="70" r="50" stroke="{{ $s['color'] }}" stroke-width="10" fill="none" stroke-linecap="round"
                                        stroke-dasharray="{{ $dash }}" stroke-dashoffset="{{ $offset }}"
                                        class="chart-draw transition-opacity hover:opacity-80"
                                        title="{{ $s['label'] }}: {{ $chartCctv[$key] }} ({{ number_format($pct, 0) }}%)"/>
                            @endforeach
                            <circle cx="70" cy="70" r="34" fill="var(--color-surface)" stroke="var(--color-border)" stroke-width="1"/>
                            <text x="70" y="68" text-anchor="middle" font-size="16" font-weight="bold" fill="var(--color-secondary)">{{ $totalCctv }}</text>
                            <text x="70" y="88" text-anchor="middle" font-size="11" fill="var(--color-text-muted)">kamera</text>
                        </svg>
                    </div>
                    <div class="flex-1">
                        @foreach ($statuses as $key => $s)
                            @php $pct = $totalCctv > 0 ? ($chartCctv[$key] / $totalCctv) * 100 : 0; @endphp
                            <div class="flex items-center gap-2 mb-2 text-[11px]">
                                <span class="w-2.5 h-2.5 rounded-full" style="background: {{ $s['color'] }}"></span>
                                <span class="font-medium text-[var(--color-secondary)]">{{ $s['label'] }}</span>
                                <span class="ml-auto text-[var(--color-text-muted)]">{{ number_format($pct, 0) }}%</span>
                                <span class="font-bold text-[var(--color-text)]">{{ $chartCctv[$key] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </x-admin::panel>
</div>

<x-admin::panel title="Ekspor Data Inspeksi" subtitle="Filter dengan range tanggal, pilih format" :divider="false" class="mb-4 border-l-3 border-l-[var(--color-primary)]">
    <form method="GET" action="{{ route('admin.inspeksi.export') }}" class="space-y-4" id="exportForm" x-data="exportForm(@js(request('start_date')), @js(request('end_date')))" @submit="if (dateError) { $event.preventDefault(); } else { loading = true; }">
        {{-- Date Presets --}}
        <div class="flex gap-2 flex-wrap mb-4 pb-4 border-b border-[var(--color-border)]" role="group" aria-label="Pilihan cepat rentang tanggal">
            <button type="button" :class="activePreset === 'today' ? 'btn-primary' : 'btn-outline'" class="btn btn-sm rounded-full" @click="applyPreset('today')" title="Hari ini">Hari ini</button>
            <button type="button" :class="activePreset === 'week' ? 'btn-primary' : 'btn-outline'" class="btn btn-sm rounded-full" @click="applyPreset('week')" title="7 hari terakhir">Minggu ini</button>
            <button type="button" :class="activePreset === 'month' ? 'btn-primary' : 'btn-outline'" class="btn btn-sm rounded-full" @click="applyPreset('month')" title="Bulan ini">Bulan ini</button>
            <button type="button" :class="activePreset === 'last_month' ? 'btn-primary' : 'btn-outline'" class="btn btn-sm rounded-full" @click="applyPreset('last_month')" title="Bulan lalu">Bulan lalu</button>
            <button type="button" :class="activePreset === 'custom' ? 'btn-primary' : 'btn-outline'" class="btn btn-sm rounded-full" @click="setCustom()" title="Rentang kustom">Kustom</button>
        </div>

        {{-- Date Inputs --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4" id="dateFields">
            <div class="flex flex-col gap-1.5">
                <label for="start_date" class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[var(--color-secondary)] uppercase tracking-[0.5px]">
                    <svg class="w-3.5 h-3.5 text-[var(--color-primary)] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    Tanggal Mulai
                </label>
                <input type="date" name="start_date" id="start_date" x-model="startDate" class="input input-bordered w-full placeholder-[var(--color-text-muted)]" placeholder="Pilih tanggal" aria-describedby="startDateHelp">
                <span id="startDateHelp" class="text-[11px] text-[var(--color-text-muted)] mt-0.5" x-text="startHint"></span>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="end_date" class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[var(--color-secondary)] uppercase tracking-[0.5px]">
                    <svg class="w-3.5 h-3.5 text-[var(--color-primary)] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2-2v12a2 2 0 002 2z"></path></svg>
                    Tanggal Akhir
                </label>
                <input type="date" name="end_date" id="end_date" x-model="endDate" class="input input-bordered w-full placeholder-[var(--color-text-muted)]" placeholder="Pilih tanggal" aria-describedby="endDateHelp" max="{{ \Carbon\Carbon::today()->format('Y-m-d') }}">
                <span id="endDateHelp" class="text-[11px] text-[var(--color-text-muted)] mt-0.5" x-text="endHint"></span>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="format" class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[var(--color-secondary)] uppercase tracking-[0.5px]">
                    <svg class="w-3.5 h-3.5 text-[var(--color-primary)] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                    Format
                </label>
                <select name="format" id="format" class="select select-bordered w-full">
                    <option value="xlsx" {{ request('format') === 'xlsx' ? 'selected' : '' }}>Excel (.xlsx)</option>
                    <option value="pdf" {{ request('format') === 'pdf' ? 'selected' : '' }}>PDF</option>
                    <option value="csv" {{ request('format') === 'csv' ? 'selected' : '' }}>CSV</option>
                </select>
            </div>
        </div>

        {{-- Validation Error --}}
        <div class="inline-flex items-center gap-2 px-3 py-3.5 rounded-[8px] border border-[#FECACA] bg-[#FEF2F2] text-[#991B1B] text-xs font-medium mt-1" id="dateError" role="alert" aria-live="polite" x-show="dateError" x-cloak>
            <svg class="w-3.5 h-3.5 text-[#EF4444] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <span>Tanggal mulai tidak boleh melebihi tanggal akhir</span>
        </div>

        {{-- Actions --}}
        <div class="flex gap-3 flex-wrap mt-4 pt-4 border-t border-[var(--color-border)]">
            <button type="submit" class="btn btn-primary" id="exportBtn" :disabled="loading || dateError">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span x-show="!loading">Ekspor Data</span>
                <span x-show="loading" x-cloak class="inline-flex items-center gap-2">
                    <span class="loading loading-spinner loading-sm" aria-hidden="true"></span>
                    Menyiapkan...
                </span>
            </button>
            <a href="{{ route('admin.inspeksi.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}" class="btn btn-secondary">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Excel Cepat</span>
            </a>
            <button type="button" class="btn btn-ghost" id="clearFilters" title="Bersihkan filter" @click="clearFilters()">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                <span>Bersihkan</span>
            </button>
        </div>
    </form>
</x-admin-panel>

<div class="grid gap-4 grid-cols-1 lg:grid-cols-[minmax(0,1.45fr)_minmax(280px,1fr)]">
    {{-- Left Column: Dapur Status + Pengawas Assignment --}}
    <div>
        <x-admin::panel class="h-full flex flex-col">
            <x-slot:head>
                <div class="flex items-center justify-between gap-2.5 mb-5">
                    <h2 class="text-sm font-bold text-[var(--color-secondary)]">Status Dapur</h2>
                    <x-kitchen-filter list-id="kitchenList" search-id="kitchenSearch" placeholder="Cari nama dapur…" />
                </div>
            </x-slot:head>
    <div id="kitchenList" class="space-y-2 flex-1">
                @forelse ($dapurs->take(5) as $dapur)
                    <div data-kitchen="card" class="flex items-center justify-between gap-4 p-4 bg-[var(--color-surface)] border border-[var(--color-border)] rounded-[12px] transition-shadow hover:shadow-sm">
                        <div class="flex-1 min-w-0">
                            <div data-kitchen="name" class="font-bold text-sm text-[var(--color-secondary)] truncate">{{ $dapur->nama }}</div>
                            <div data-kitchen="meta" class="text-[11px] text-[var(--color-text-muted)] mt-0.5 truncate">{{ $dapur->wilayah ?? '-' }}</div>
                            <progress class="progress {{ $dapur->status === 'operasional' ? 'progress-success' : ($dapur->status === 'perlu_perhatian' ? 'progress-warning' : 'progress-error') }} h-[6px] mt-2" value="{{ $dapur->progress ?? 0 }}" max="100"></progress>
                            <div class="flex gap-4 text-[11px] text-[var(--color-text-muted)] mt-1">
                                <span>{{ $dapur->cctvs_count ?? 0 }} kamera</span>
                                <span>{{ $dapur->progress ?? 0 }}%</span>
                            </div>
                        </div>
                        <x-status-badge :status="$dapur->status_badge" :label="$dapur->status_label" />
                    </div>
                @empty
                    <div class="text-center py-8 text-[var(--color-text-muted)]">
                        Belum ada dapur terdaftar
                    </div>
                @endforelse
            </div>
            <div class="mt-4 text-right">
                <a href="{{ route('admin.dapurs.index') }}" class="btn btn-ghost">Lihat semua dapur →</a>
            </div>
        </x-admin-panel>

    </div>

    {{-- Right Column: CCTV + Activity --}}
    <div class="grid gap-4 max-w-full overflow-hidden">
        {{-- Camera Panel --}}
        <x-admin::panel title="Pratinjau CCTV" subtitle="Status terkini perangkat" :divider="false" class="max-w-full overflow-hidden">
            @if ($previewCctvs->count() > 0)
                <div x-data="{ idx: 0, items: @js($previewCctvs->values()->all()) }" class="space-y-2">
                    <div class="flex items-center justify-between p-3 bg-[var(--color-surface)] rounded-lg">
                        <div>
                            <h3 x-text="items[idx]?.nama ?? 'Kamera'" class="text-sm font-semibold text-[var(--color-text)]"></h3>
                            <p x-text="items[idx]?.dapur ?? '-'" class="text-[11px] text-[var(--color-text-muted)]"></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button"
                                    @click="idx = idx > 0 ? idx - 1 : items.length - 1"
                                    class="w-8 h-8 rounded-lg flex items-center justify-center bg-[var(--color-surface)] border border-[var(--color-border)] text-[var(--color-text)] hover:bg-[#F3F4F6] transition-colors"
                                    title="Sebelumnya">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                            </button>
                            <span x-text="idx + 1 + ' / ' + items.length" class="text-xs font-medium whitespace-nowrap text-[var(--color-text-muted)]"></span>
                            <button type="button"
                                    @click="idx = idx < items.length - 1 ? idx + 1 : 0"
                                    class="w-8 h-8 rounded-lg flex items-center justify-center bg-[var(--color-surface)] border border-[var(--color-border)] text-[var(--color-text)] hover:bg-[#F3F4F6] transition-colors"
                                    title="Selanjutnya">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                        </div>
                    </div>

                    <div class="aspect-video bg-black rounded-lg overflow-hidden min-h-[200px]">
                        @foreach ($previewCctvs as $index => $cctv)
                            <template x-if="idx === {{ $index }}">
                                <div x-data="cctvPlayer(@js($cctv['stream_url'] ?? ''), false, @js($cctv['status']), @js($cctv['web_rtc_url'] ?? ''))"
                                     class="w-full h-full flex items-center justify-center relative">
                                    @if ($cctv['stream_url'] || $cctv['web_rtc_url'])
                                        <video class="absolute inset-0 w-full h-full object-cover" controls autoplay muted playsinline crossorigin="anonymous" preload="none"></video>
                                        <span class="absolute top-2 right-2 z-20 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-tightest whitespace-nowrap"
                                              :class="status === 'online' ? 'bg-green-50 text-green-700' : (status === 'offline' ? 'bg-red-50 text-red-700' : 'bg-yellow-50 text-yellow-700')"
                                              x-text="status.charAt(0).toUpperCase() + status.slice(1)">
                                            {{ ucfirst($cctv['status']) }}
                                        </span>
                                        <div class="absolute inset-0 z-10 flex-col items-center justify-center bg-black/80" x-show="error" x-cloak>
                                            <svg class="w-16 h-16 mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                            <p class="text-xs text-white text-center">Feed tidak tersedia</p>
                                            <p class="text-[10px] text-white/40">Gagal memuat stream</p>
                                        </div>
                                    @else
                                        <div class="flex flex-col items-center justify-center text-white h-full">
                                            <span class="mb-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-tightest whitespace-nowrap {{ $cctv['status'] === 'online' ? 'bg-green-100 text-green-800' : ($cctv['status'] === 'offline' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">
                                                {{ ucfirst($cctv['status']) }}
                                            </span>
                                            <svg class="w-16 h-16 mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                            <p class="text-sm">Feed belum terhubung</p>
                                            <p class="text-[10px] text-white/40">
                                                @if ($cctv['status'] === 'online')
                                                    Stream belum dikonfigurasi
                                                @elseif (! $cctv['stream_url'] && ! $cctv['web_rtc_url'])
                                                    Belum ada URL stream
                                                @else
                                                    Tidak dapat dimuat
                                                @endif
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            </template>
                        @endforeach
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <a :href="items[idx]?.show_url || '#'"
                           class="btn btn-sm btn-secondary"
                           title="Buka detail kamera">Buka kamera ini</a>
                        <a href="{{ route('admin.cctvs.index') }}"
                           class="btn btn-sm btn-primary">Lihat semua CCTV</a>
                    </div>
                </div>
            @else
                <div class="bg-[#1a1a1a] rounded-lg p-6 text-center min-h-[160px] flex flex-col justify-center items-center gap-3">
                    <div class="text-[48px] text-[#444]">▥</div>
                    <strong class="text-white">Pratinjau Kamera Dapur</strong>
                    <small class="text-[#888]">Belum ada kamera CCTV terdata</small>
                </div>
            @endif
        </x-admin-panel>

        {{-- Activity Feed --}}
        <x-admin::panel title="Aktivitas Terbaru" subtitle="Terbaru" :divider="false" class="max-w-full overflow-hidden">
            <div class="space-y-4">
                @forelse ($recentActivities as $activity)
                    @php
                        $colorMap = [
                            'green' => 'bg-green-100 text-green-600',
                            'yellow' => 'bg-yellow-100 text-yellow-600',
                            'purple' => 'bg-purple-100 text-purple-600',
                            'blue' => 'bg-blue-100 text-blue-600',
                        ];
                        $c = $colorMap[$activity['color'] ?? 'green'] ?? 'bg-green-100 text-green-600';
                    @endphp
                    <div class="flex items-start gap-3 p-3 bg-[var(--color-surface)] rounded-lg">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ $c }}">
                            {{ $activity['icon'] }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <strong>{{ $activity['title'] }}</strong>
                            <p class="text-sm text-[var(--color-text-muted)]">{{ $activity['subtitle'] }}</p>
                        </div>
                        <time class="text-sm text-[var(--color-text-muted)]">{{ $activity['time']->format('d M Y, H:i') }}</time>
                    </div>
                @empty
                    <div class="text-center py-8 text-[var(--color-text-muted)]">
                        Belum ada aktivitas terbaru
                    </div>
                @endforelse
            </div>
        </x-admin-panel>
    </div>
</div>
@endsection
