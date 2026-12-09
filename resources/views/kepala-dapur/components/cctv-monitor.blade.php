@props(['cam' => []])

@php
    $statusClass = $cam['status'] === 'online' ? 'bg-green-50 text-green-700' : ($cam['status'] === 'offline' ? 'bg-red-50 text-red-700' : 'bg-yellow-50 text-yellow-700');
    $statusText = ucfirst($cam['status']);
    $hasStream = $cam['stream_url'] ?? $cam['web_rtc_url'] ?? false;
@endphp

<div x-data="cctvPlayer(@js($cam['stream_url'] ?? ''), true, @js($cam['status']), @js($cam['web_rtc_url'] ?? ''))"
     class="w-full h-full flex items-center justify-center relative">
    @if ($cam['status'] === 'maintenance')
        <div class="flex flex-col items-center justify-center text-white h-full">
            <span class="mb-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-tightest whitespace-nowrap {{ $statusClass }}">
                {{ $statusText }}
            </span>
            <x-heroicon name="cog" class="w-16 h-16 mb-2 opacity-50" />
            <p class="text-sm text-center">Kamera dalam perawatan</p>
            <p class="text-[10px] text-white/40 mt-2">Stream sementara tidak ditampilkan sampai perawatan selesai.</p>
        </div>
    @elseif ($cam['status'] === 'offline')
        <div class="flex flex-col items-center justify-center text-white h-full">
            <span class="mb-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-tightest whitespace-nowrap {{ $statusClass }}">
                {{ $statusText }}
            </span>
            <x-heroicon name="eye-slash" class="w-16 h-16 mb-2 opacity-50" />
            <p class="text-sm text-center">Kamera offline</p>
            <p class="text-[10px] text-white/40 mt-2">Kamera tidak terhubung. Hubungi admin bila berlangsung lama.</p>
        </div>
    @elseif ($hasStream)
        <video class="absolute inset-0 w-full h-full object-cover" autoplay muted playsinline crossorigin="anonymous" preload="none"></video>
        <span class="absolute top-2 right-2 z-20 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-tightest whitespace-nowrap {{ $statusClass }}">
            {{ $statusText }}
        </span>
        <div class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-black/80" x-show="error" x-cloak>
            <x-heroicon name="warning" class="w-16 h-16 mb-2 opacity-50" />
            <p class="text-xs text-white text-center">Feed tidak tersedia</p>
            <p class="text-[10px] text-white/40">Gagal memuat stream</p>
        </div>
    @else
        <div class="flex flex-col items-center justify-center text-white h-full">
            <span class="mb-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-tightest whitespace-nowrap {{ $statusClass }}">
                {{ $statusText }}
            </span>
            <x-heroicon name="video" class="w-16 h-16 mb-2 opacity-50" />
            <p class="text-sm text-center">{{ $cam['nama'] ?? 'Kamera' }}</p>
            <p class="text-[10px] text-white/40 mt-2">Stream belum dikonfigurasi untuk kamera ini</p>
        </div>
    @endif
</div>
