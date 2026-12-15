@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'titleClass' => 'text-[28px] font-extrabold tracking-[-0.5px]',
    'variant' => 'standar', // 'standar': heading admin/pimpinan; 'kompak': heading pengawas & kepala dapur (turun ke satu kolom di layar sempit)
])

{{--
    Heading standar halaman (eyebrow + judul + subjudul + aksi kanan).
    Wajib kirim eyebrow eksplisit per area (mis. "Genta · Admin Panel").

    <x-ui::page-heading eyebrow="Genta · Admin Panel" title="Manajemen User" subtitle="Kelola user...">
        <x-slot:actions>
            <a href="..." class="btn btn-primary">Tambah User</a>
        </x-slot:actions>
    </x-ui::page-heading>
--}}
@if ($variant === 'kompak')
    <div class="mb-[23px] flex flex-wrap items-start justify-between gap-4 max-[900px]:flex-col">
        <div class="min-w-0">
            @if ($eyebrow)
                <div class="text-[11px] font-extrabold uppercase tracking-[1.4px] text-primary">{{ $eyebrow }}</div>
            @endif
            <h1 class="mt-1 mb-0.5 text-2xl font-extrabold tracking-[-0.5px] text-secondary min-[901px]:text-[28px]">{{ $title }}</h1>
            @if ($subtitle)
                <div class="text-sm text-text-muted">{{ $subtitle }}</div>
            @endif
        </div>

        @isset($actions)
            <div class="flex w-full gap-2 max-[520px]:flex-col sm:w-auto sm:flex-row [&_.btn]:w-full min-[521px]:[&_.btn]:w-auto">
                {{ $actions }}
            </div>
        @endisset
    </div>
@else
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4 mb-6">
        <div>
            @if ($eyebrow)
                <div class="text-primary text-xs font-extrabold uppercase tracking-[1.4px]">{{ $eyebrow }}</div>
            @endif
            <h1 class="{{ $titleClass }} mt-1 mb-1">{{ $title }}</h1>
            @if ($subtitle)
                <div class="text-text-muted text-sm mt-1">{{ $subtitle }}</div>
            @endif
        </div>

        @isset($actions)
            <div class="flex gap-3 shrink-0 self-start flex-wrap">{{ $actions }}</div>
        @endisset
    </div>
@endif
