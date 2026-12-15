@props([
    'name',
    'variant' => 'standar', // 'standar': pola umum (margin & gap longgar); 'padat': pola form auth lama (margin & gap lebih rapat)
])

{{--
    Pesan error validasi satu field, dirender dari @error di dalam komponen.

    <x-ui::form-error name="email" />
--}}
@php
    $boxClass = $variant === 'padat'
        ? 'mt-1.5 text-sm text-red-600 flex items-center gap-1'
        : 'mt-2 text-sm text-red-600 flex items-center gap-1.5';
    $iconClass = $variant === 'padat' ? 'w-4 h-4' : 'w-4 h-4 flex-shrink-0';
@endphp

@error($name)
    <p class="{{ $boxClass }}">
        <svg class="{{ $iconClass }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 11-2 0 1 1 0 012 0z" clip-rule="evenodd"></path></svg>
        <span>{{ $message }}</span>
    </p>
@enderror
