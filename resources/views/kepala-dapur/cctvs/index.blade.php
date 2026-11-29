@extends('kepala-dapur.layouts.app', ['pageTitle' => 'Monitoring CCTV'])

@section('page_content')
<x-kepala-dapur::page-heading title="Monitoring CCTV" subtitle="Kamera CCTV di dapur Anda" />

<x-kepala-dapur::panel title="Kamera CCTV" subtitle="Daftar semua kamera di dapur Anda">
    @php
        $user = auth()->user();
        $dapurs = \App\Models\Dapur::forUser($user)->with('cctvs')->get();
    @endphp

    @if ($dapurs->count() > 0)
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            @foreach ($dapurs as $dapur)
                <div class="bg-white border border-[var(--color-border)] rounded-[14px] p-[18px] mb-6">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="font-semibold text-[var(--color-secondary)]">{{ $dapur->nama }}</h4>
                        <span class="badge {{ $dapur->cctvs->where('status', 'online')->count() === $dapur->cctvs->count() && $dapur->cctvs->count() > 0 ? 'badge-success' : 'badge-warning' }}">
                            {{ $dapur->cctvs->where('status', 'online')->count() }}/{{ $dapur->cctvs->count() }}
                        </span>
                    </div>
                    @if ($dapur->cctvs->count() > 0)
                        <div class="space-y-2">
                            @foreach ($dapur->cctvs as $cctv)
                                <div class="flex items-center justify-between p-2 rounded-lg border border-[var(--color-border)] bg-[var(--color-base-200)]">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="text-[var(--color-text-muted)] shrink-0 text-xs">CAM-{{ str_pad($cctv->camera_number ?? 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="truncate text-sm">{{ $cctv->nama }}</span>
                                        @if ($cctv->section)
                                            <span class="text-[10px] text-[var(--color-text-muted)] ml-2">{{ $cctv->section }}</span>
                                        @endif
                                    </div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold whitespace-nowrap"
                                          :class="{'bg-green-50 text-green-700': '{{ $cctv->status }}' === 'online', 'bg-red-50 text-red-700': '{{ $cctv->status }}' === 'offline', 'bg-yellow-50 text-yellow-700': '{{ $cctv->status }}' !== 'online' && '{{ $cctv->status }}' !== 'offline'}">
                                        {{ ucfirst($cctv->status) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-[var(--color-text-muted)] italic">Belum ada CCTV</p>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <x-kepala-dapur::empty-state title="Belum Ada CCTV" message="Tidak ada kamera CCTV terdaftar di dapur Anda." />
    @endif
</x-kepala-dapur::panel>

@endsection
