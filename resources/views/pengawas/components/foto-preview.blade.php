@props(['photoUrl'])

@php
    $displayUrl = $photoUrl;
    if ($photoUrl && !str_starts_with($photoUrl, 'data:')) {
        $displayUrl = asset('storage/' . $photoUrl);
    }
@endphp

@if ($displayUrl)
<div class="rounded-lg border border-border bg-surface p-2 cursor-pointer" @click="open(@js($displayUrl))">
    <img src="{{ $displayUrl }}" alt="Foto Laporan" class="w-full max-h-[420px] object-contain rounded-md">
    <p class="text-[10px] text-text-muted mt-1 text-center">Klik untuk memperbesar</p>
</div>
@else
<p class="text-sm text-text-muted italic">Foto belum diambil pengawas.</p>
@endif
