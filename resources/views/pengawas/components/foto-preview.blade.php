@props(['photoUrl'])

@if ($photoUrl)
<div class="rounded-lg border border-border bg-surface p-2 cursor-pointer" @click="open(@js($photoUrl))">
    <img src="{{ $photoUrl }}" alt="Foto Laporan" class="w-full max-h-[420px] object-contain rounded-md">
    <p class="text-[10px] text-text-muted mt-1 text-center">Klik untuk memperbesar</p>
</div>
@else
<p class="text-sm text-text-muted italic">Foto belum diambil pengawas.</p>
@endif
