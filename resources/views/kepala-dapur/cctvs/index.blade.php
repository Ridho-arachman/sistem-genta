@extends('kepala-dapur.layouts.app', ['pageTitle' => 'Monitoring CCTV'])

@section('page_content')
<x-kepala-dapur::page-heading title="Monitoring CCTV" subtitle="Kamera CCTV di dapur Anda" />

<x-kepala-dapur::panel title="Kamera CCTV" subtitle="Pilih kamera untuk dipantau · hanya stream yang aktif dijalankan">
    @php
        $user = auth()->user();
        $dapurIds = $user->getAccessibleDapurIds();
    @endphp

    @if ($cctvs->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ($cctvs as $cctv)
                @php
                    $camNumber = str_pad($cctv->camera_number ?? 1, 2, '0', STR_PAD_LEFT);
                    $cam = [
                        'id' => $cctv->id,
                        'nama' => $cctv->nama ?? 'Kamera',
                        'dapur' => $cctv->dapur->nama ?? '-',
                        'camera_number' => $cctv->camera_number,
                        'status' => $cctv->status,
                        'stream_url' => $cctv->stream_url,
                        'web_rtc_url' => $cctv->web_rtc_url,
                        'show_url' => route('kepala-dapur.cctvs.show', $cctv),
                    ];
                    $statusClass = $cam['status'] === 'online' ? 'bg-green-50 text-green-700' : ($cam['status'] === 'offline' ? 'bg-red-50 text-red-700' : 'bg-yellow-50 text-yellow-700');
                    $statusText = ucfirst($cam['status']);
                @endphp

                <div class="bg-[var(--color-base-200)] border border-[var(--color-border)] rounded-lg overflow-hidden flex flex-col h-full">
                    <div class="p-3 border-b border-[var(--color-border)]">
                        <div class="flex items-center justify-between mb-2">
                            <h4 class="font-semibold text-[var(--color-secondary)] truncate">{{ $cam['nama'] }}</h4>
                            <a href="{{ route('kepala-dapur.cctvs.show', $cctv) }}"
                               class="btn btn-xs text-[var(--color-primary)]">Detail</a>
                        </div>
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-[var(--color-text-muted)] shrink-0 text-xs">CAM-{{ $camNumber }}</span>
                            <span class="truncate text-sm text-[var(--color-text)]">{{ $cam['dapur'] }}</span>
                            @if ($cctv->section)
                                <span class="text-[10px] text-[var(--color-text-muted)] ml-2">{{ $cctv->section }}</span>
                            @endif
                        </div>
                        <span class="mt-2 inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold whitespace-nowrap {{ $statusClass }}">
                            {{ $statusText }}
                        </span>
                    </div>

                    <div class="aspect-video bg-black p-1">
                        <x-kepala-dapur::cctv-monitor :cam="$cam" />
                    </div>

                    <div class="px-3 py-2 border-t border-[var(--color-border)]">
                        <a href="{{ route('kepala-dapur.cctvs.show', $cctv) }}"
                           class="btn btn-sm w-full text-center">Buka kamera ini</a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $cctvs->links() }}
        </div>
    @else
        <x-kepala-dapur::empty-state title="Belum Ada CCTV" message="Tidak ada kamera CCTV terdaftar di dapur Anda." />
    @endif
</x-kepala-dapur::panel>

@endsection
