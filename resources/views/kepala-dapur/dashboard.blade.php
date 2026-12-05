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

<!-- Live monitoring CCTV: satu layar besar + pemilih kamera -->
<x-kepala-dapur::panel title="Live Monitoring CCTV" subtitle="Pantau kamera dapur Anda secara langsung" icon="video">
    @php
        $cctvCount = $cameras->count();
    @endphp

    @if ($cctvCount > 0)
        <div x-data="{ idx: 0, items: @js($cameras->values()) }" class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_300px] gap-4 overflow-hidden">
            <!-- Area video besar -->
            <div class="flex flex-col gap-3 rounded-lg border border-[var(--color-border)] bg-black overflow-hidden">
                <div class="flex items-center justify-between p-2 bg-black/30 border-b border-[var(--color-border)]">
                    <div>
                        <h3 x-text="items[idx]?.nama ?? 'Kamera'" class="text-sm font-semibold text-white truncate"></h3>
                        <p x-text="items[idx]?.dapur ?? '-'" class="text-[10px] text-white/60 truncate"></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button"
                                @click="idx = idx > 0 ? idx - 1 : items.length - 1"
                                class="w-7 h-7 rounded flex items-center justify-center bg-[var(--color-surface)] border border-[var(--color-border)] text-[var(--color-text)] hover:bg-[#F3F4F6] transition-colors"
                                title="Kamera sebelumnya">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                        </button>
                        <span x-text="idx + 1 + ' / ' + items.length" class="text-[10px] font-medium whitespace-nowrap text-white"></span>
                        <button type="button"
                                @click="idx = idx < items.length - 1 ? idx + 1 : 0"
                                class="w-7 h-7 rounded flex items-center justify-center bg-[var(--color-surface)] border border-[var(--color-border)] text-[var(--color-text)] hover:bg-[#F3F4F6] transition-colors"
                                title="Kamera selanjutnya">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </button>
                    </div>
                </div>

                <div class="aspect-video bg-black rounded-lg overflow-hidden flex-1 relative">
                    @foreach ($cameras as $index => $cam)
                        <template x-if="idx === {{ $index }}">
                            <x-kepala-dapur::cctv-monitor :cam="$cam" />
                        </template>
                    @endforeach
                </div>

                <div class="px-4 py-2 bg-black/20 border-t border-[var(--color-border)]">
                    <a :href="items[idx]?.show_url || '#'"
                       class="btn btn-sm w-full text-center"
                       title="Buka detail kamera ini">Buka kamera ini</a>
                </div>
            </div>

            <!-- Daftar kamera untuk dipilih -->
            <div class="flex flex-col gap-1.5 min-h-0">
                <h4 class="text-xs font-semibold text-[var(--color-text-muted)] uppercase mb-0">Pilih Kamera</h4>
                <div class="flex flex-col gap-1.5">
                    @foreach ($cameras as $index => $cam)
                        @php
                            $camNumber = str_pad($cam['camera_number'] ?? 1, 2, '0', STR_PAD_LEFT);
                            $camStatusClass = $cam['status'] === 'online' ? 'bg-green-50 text-green-700' : ($cam['status'] === 'offline' ? 'bg-red-50 text-red-700' : 'bg-yellow-50 text-yellow-700');
                            $camStatusText = ucfirst($cam['status']);
                        @endphp
                        <button type="button"
                                @click="idx = {{ $index }}"
                                :class="{'bg-[var(--color-primary)]/10 border-[var(--color-primary)] text-[var(--color-primary)]': idx === {{ $index }}, 'border-[var(--color-border)] text-[var(--color-text)] hover:bg-[var(--color-surface)]': idx !== {{ $index }}}"
                                class="w-full flex items-center justify-between p-2 rounded-lg border text-sm transition-colors text-left group">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="text-[var(--color-text-muted)] shrink-0 text-xs">CAM-{{ $camNumber }}</span>
                                <span class="font-semibold truncate">{{ $cam['nama'] }}</span>
                                <span class="text-[10px] text-[var(--color-text-muted)] ml-2 truncate">{{ $cam['dapur'] }}</span>
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold whitespace-nowrap {{ $camStatusClass }}">
                                {{ $camStatusText }}
                            </span>
                        </button>
                    @endforeach
                </div>
                <a href="{{ route('kepala-dapur.cctvs.index') }}"
                   class="btn btn-sm btn-primary w-full mt-1">Lihat semua CCTV</a>
            </div>
        </div>
    @else
        <div class="bg-[#1a1a1a] rounded-lg p-6 text-center min-h-[320px] flex flex-col justify-center items-center gap-3">
            <div class="text-[48px] text-[#444]">▥</div>
            <strong class="text-white">Belum ada kamera CCTV</strong>
            <small class="text-[#888]">Tidak ada kamera yang dapat dipantau di dapur Anda.</small>
        </div>
    @endif
</x-kepala-dapur::panel>

@endsection
