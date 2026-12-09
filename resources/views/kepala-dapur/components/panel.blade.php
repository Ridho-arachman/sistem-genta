@props([
    'title' => null,
    'icon' => null,
    'subtitle' => null,
    'divider' => true,
])

{{--
    Pembungkus kartu standar halaman kepala dapur (card + border + card-body).
    Komponen lokal, tidak bergantung admin/pengawas.

    Pemakaian:
    <x-kepala-dapur-panel title="Dapur Terpantau" icon="home">
        <x-slot:actions>...</x-slot:actions>
        ...isi...
    </x-kepala-dapur-panel>

    Slot:
    - actions : aksi di kanan head
--}}
<div {{ $attributes->merge(['class' => 'card border border-[var(--color-border)] bg-base-100']) }}>
    <div class="card-body">
        @if ($title || isset($actions))
        <div class="card-title flex items-center gap-2.5 mb-5 {{ $divider ? 'pb-4 border-b border-[var(--color-border)]' : '' }}">
            @if ($icon || isset($iconSvg))
                <div class="w-[28px] h-[28px] rounded-[9px] bg-[var(--color-surface)] border border-[var(--color-border)] flex items-center justify-center text-[14px] text-[var(--color-secondary)] shrink-0">
                    @if ($icon)
                        <x-heroicon :name="$icon" class="h-5 w-5 shrink-0" />
                    @endif
                    @isset($iconSvg)
                        {!! $iconSvg !!}
                    @endif
                </div>
            @endif
            <div class="min-w-0">
                <h3 class="font-bold text-[var(--color-secondary)]">{{ $title }}</h3>
                @if ($subtitle)
                    <p class="text-[var(--color-text-muted)] text-sm mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="ml-auto flex gap-3 shrink-0">{{ $actions }}</div>
            @endif
        </div>
        @endif
        {{ $slot }}
    </div>
</div>
