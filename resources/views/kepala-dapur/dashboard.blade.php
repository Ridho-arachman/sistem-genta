@extends('kepala-dapur.layouts.app', ['pageTitle' => 'Dashboard Kepala Dapur'])

@section('page_content')
<x-kepala-dapur::page-heading title="Dashboard Kepala Dapur" subtitle="Monitoring CCTV dapur Anda · {{ now()->translatedFormat('l, d F Y') }}" />

<!-- 4 stat-card ringkasan monitoring CCTV dapur -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <x-kepala-dapur::stat-card label="Total Dapur" :value="$stats['total_dapur']" note="Dapur yang ditugaskan ke Anda" icon="⌂" />
    <x-kepala-dapur::stat-card label="Kamera Online" :value="$stats['cctv_online'] . '/' . $stats['total_cctv']" icon="▣" value-class="text-green-800" icon-class="bg-green-100 text-green-800"
        :note="$stats['total_cctv'] > 0 ? number_format($stats['cctv_online'] / $stats['total_cctv'] * 100, 1, ',', '.') . '%' : '0%'" />
    <x-kepala-dapur::stat-card label="Kamera Offline" :value="$stats['cctv_offline']" icon="◌" value-class="text-red-800" icon-class="bg-red-100 text-red-800" note="Butuh penanganan" />
    <x-kepala-dapur::stat-card label="Maintenance" :value="$stats['cctv_maintenance']" icon="◐" value-class="text-yellow-800" icon-class="bg-yellow-100 text-yellow-800" note="Sedang perawatan" />
</div>

<!-- Panel daftar dapur yang ditugaskan dengan status CCTV per dapur -->
<x-kepala-dapur::panel title="Dapur Terpantau" subtitle="Status CCTV dapur yang Anda kelola" icon="home">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @forelse ($dapurs as $dapur)
            @php
                $cctvs = $dapur->cctvs;
                $total = $cctvs->count();
                $online = $cctvs->where('status', 'online')->count();
                $offline = $cctvs->where('status', 'offline')->count();
                $maintenance = $cctvs->where('status', 'maintenance')->count();
            @endphp

            <!-- 1 kartu dapur + ringkasan + daftar CCTV -->
            <article class="bg-white border border-[var(--color-border)] rounded-[14px] p-[18px] flex flex-col min-h-[320px]">
                <div class="flex items-start justify-between gap-4 mb-3">
                    <div class="min-w-0">
                        <h3 class="font-bold text-[var(--color-secondary)]">{{ $dapur->nama }}</h3>
                        <p class="text-sm text-[var(--color-text-muted)]">{{ $dapur->kecamatan ?? '' }}{{ $dapur->kabupaten_kota ? ', ' . $dapur->kabupaten_kota : '' }}</p>
                    </div>
                    <span class="badge {{ $online === $total && $total > 0 ? 'badge-success' : 'badge-warning' }}">{{ $online }}/{{ $total }} kamera online</span>
                </div>

                <div class="grid grid-cols-3 gap-2 text-sm mt-2">
                    <div class="p-2 bg-[var(--color-surface)] rounded-lg border border-[var(--color-border)] text-center">
                        <p class="text-[var(--color-text-muted)] text-[10px] uppercase font-semibold mb-1">Total</p>
                        <p class="font-semibold text-[var(--color-secondary)]">{{ $total }}</p>
                    </div>
                    <div class="p-2 bg-green-50 rounded-lg border border-green-100 text-center">
                        <p class="text-[var(--color-success)] text-[10px] uppercase font-semibold mb-1">Online</p>
                        <p class="font-semibold text-[var(--color-success)]">{{ $online }}</p>
                    </div>
                    <div class="p-2 bg-red-50 rounded-lg border border-red-100 text-center">
                        <p class="text-[var(--color-error)] text-[10px] uppercase font-semibold mb-1">Offline</p>
                        <p class="font-semibold text-[var(--color-error)]">{{ $offline }}</p>
                    </div>
                </div>

                <p class="text-xs text-[var(--color-text-muted)] mt-2">
                    Maintenance: {{ $maintenance }} kamera
                </p>

                <!-- Daftar CCTV -->
                @if ($total > 0)
                    <div class="mt-4 flex-grow overflow-y-auto">
                        <h4 class="text-xs font-semibold text-[var(--color-text-muted)] uppercase mb-2">Kamera</h4>
                        <div class="space-y-1.5">
                            @foreach ($cctvs as $cctv)
                                <a href="{{ route('kepala-dapur.cctvs.show', $cctv) }}"
                                   class="flex items-center justify-between p-2 rounded-lg border border-[var(--color-border)] bg-[var(--color-base-200)] hover:bg-[var(--color-surface-hover)] transition-colors text-sm">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="text-[var(--color-text-muted)] shrink-0">CAM-{{ str_pad($cctv->camera_number ?? 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="truncate">{{ $cctv->nama }}</span>
                                        @if ($cctv->section)
                                            <span class="text-[10px] text-[var(--color-text-muted)] ml-2">{{ $cctv->section }}</span>
                                        @endif
                                    </div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold whitespace-nowrap"
                                          :class="{'bg-green-50 text-green-700': '{{ $cctv->status }}' === 'online', 'bg-red-50 text-red-700': '{{ $cctv->status }}' === 'offline', 'bg-yellow-50 text-yellow-700': '{{ $cctv->status }}' !== 'online' && '{{ $cctv->status }}' !== 'offline'}">
                                        {{ ucfirst($cctv->status) }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="mt-4 flex-grow flex items-center justify-center text-[var(--color-text-muted)] text-sm py-4">
                        Belum ada CCTV terdaftar di dapur ini.
                    </div>
                @endif

                <div class="mt-auto pt-3 border-t border-[var(--color-border)]">
                    <a href="{{ route('kepala-dapur.dapurs.show', $dapur) }}" class="btn btn-sm btn-secondary w-full">Lihat Detail Dapur</a>
                </div>
            </article>
        @empty
            <div class="col-span-full text-center text-[var(--color-text-muted)] py-16">
                <p class="text-lg">Belum ada dapur yang ditugaskan ke Anda.</p>
                <p class="text-sm mt-1">Hubungi admin untuk ditetapkan sebagai kepala dapur.</p>
            </div>
        @endforelse
    </div>
</x-kepala-dapur::panel>

@endsection
