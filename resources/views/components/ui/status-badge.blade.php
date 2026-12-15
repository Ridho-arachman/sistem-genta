@props([
    'status' => 'ok',
    'label' => null,
    'variant' => 'pill', // 'pill': badge latar penuh rounded-full (status dapur/inspeksi); 'badge': komponen badge daisyUI (status laporan pengawas)
])

@php
    $label = $label ?? ucfirst(str_replace('_', ' ', $status));
@endphp

@if ($variant === 'badge')
    @php
        $badgeColors = [
            'diperiksa' => 'badge-info',
            'temuan' => 'badge-error',
            'tindak lanjut' => 'badge-warning',
            'selesai' => 'badge-success',
        ];
    @endphp
    <span class="badge {{ $badgeColors[$status] ?? 'badge-info' }}">{{ $label }}</span>
@else
    @php
        $classes = [
            'ok' => 'bg-green-100 text-green-800',
            'warn' => 'bg-yellow-100 text-yellow-800',
            'off' => 'bg-red-100 text-red-800',
        ];
        $class = $classes[$status] ?? $classes['ok'];
    @endphp
    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase tracking-wider whitespace-nowrap {{ $class }}">
        {{ $label }}
    </span>
@endif
