@props([
    'title' => null,
    'icon' => null,
    'subtitle' => null,
    'divider' => true,
    'flush' => false,
    'variant' => 'standar', // 'standar': judul & subtitle sebaris (admin/pimpinan); 'bertumpuk': judul & subtitle bertumpuk dalam satu kolom (kepala dapur)
])

{{--
    Pembungkus kartu standar (card + border + card-body).

    Pemakaian:
    <x-ui::panel title="Data Dapur" icon="home" subtitle="Total 12 dapur">
        <x-slot:actions>...</x-slot:actions>
        ...isi...
    </x-ui::panel>

    Slot:
    - actions : aksi di kanan head
    - iconSvg : ikon custom (svg/karakter mentah) kalau tidak pakai prop icon (nama heroicon)
    - head    : override penuh area head (mis. headline justify-between)
--}}
<div {{ $attributes->merge(['class' => 'card border border-border bg-base-100']) }}>
    @if ($flush)
        {{ $slot }}
    @else
    <div class="card-body">
        @isset($head)
            {{ $head }}
        @elseif ($title || isset($actions))
            <div class="card-title flex flex-wrap items-center gap-x-2.5 gap-y-1 mb-5 {{ $divider ? 'pb-4 border-b border-border' : '' }}">
                @if ($variant === 'bertumpuk')
                    @if ($icon || isset($iconSvg))
                        <div class="w-[28px] h-[28px] rounded-[9px] bg-surface border border-border flex items-center justify-center text-[14px] text-secondary shrink-0">
                            @if ($icon)
                                <x-heroicon :name="$icon" class="h-5 w-5 shrink-0" />
                            @endif
                            @isset($iconSvg)
                                {!! $iconSvg !!}
                            @endisset
                        </div>
                    @endif
                    <div class="min-w-0">
                        <h3 class="font-bold text-secondary">{{ $title }}</h3>
                        @if ($subtitle)
                            <p class="text-text-muted text-sm mt-0.5">{{ $subtitle }}</p>
                        @endif
                    </div>
                    @isset($actions)
                        <div class="ml-auto flex gap-3 shrink-0">{{ $actions }}</div>
                    @endisset
                @else
                    @if ($icon || isset($iconSvg))
                        <span class="w-6 h-6 rounded-lg bg-primary/10 text-primary grid place-items-center text-xs">
                            @if ($icon)
                                <x-heroicon :name="$icon" class="w-4 h-4" />
                            @else
                                {{ $iconSvg }}
                            @endif
                        </span>
                    @endif
                    <h2 class="text-sm font-bold text-secondary">{{ $title }}</h2>
                    @if ($subtitle)
                        <small class="text-xs text-text-muted">{{ $subtitle }}</small>
                    @endif
                    @isset($actions)
                        <div class="ml-auto flex items-center gap-2">{{ $actions }}</div>
                    @endisset
                @endif
            </div>
        @endif
        {{ $slot }}
    </div>
    @endif
</div>
