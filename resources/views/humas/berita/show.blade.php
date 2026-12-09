@extends('admin.layouts.app', ['pageTitle' => 'Detail Berita'])

@section('page_content')
<x-admin::page-heading eyebrow="Humas · Berita" title="Detail Berita" subtitle="{{ $berita->judul }}">
    <x-slot:actions>
        <a href="{{ route('ruang.humas.berita.edit', $berita) }}"
           class="btn btn-secondary">
            <x-heroicon name="pencil" class="w-3 h-3 mr-1" />
            <span>Edit</span>
        </a>
        <a href="{{ route('ruang.humas.berita.index') }}"
           class="btn btn-outline">Kembali</a>
    </x-slot:actions>
</x-admin::page-heading>

<div class="max-w-3xl mx-auto">
    <div class="card border border-[var(--color-border)] bg-base-100 shadow-sm">
        <div class="card-body">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6 mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-[var(--color-secondary)] mb-2">{{ $berita->judul }}</h1>
                    <div class="flex items-center gap-4 text-[var(--color-text-muted)] text-sm">
                        <span class="badge {{ $berita->status === 'published' ? 'badge-success' : 'badge-warning' }}">
                            {{ ucfirst($berita->status) }}
                        </span>
                        <span>Ditulis oleh {{ $berita->author?->name ?? '-' }}</span>
                        @if ($berita->published_at)
                            <span>· {{ $berita->published_at->format('d M Y H:i') }}</span>
                        @endif
                    </div>
                    <p class="text-lg text-[var(--color-text)] mt-4">{{ $berita->ringkasan }}</p>
                </div>
                <div class="lg:w-64">
                    @if ($berita->gambar)
                        <img src="{{ Storage::url($berita->gambar) }}"
                             alt="{{ $berita->judul }}"
                             class="w-full rounded-lg border border-[var(--color-border)] object-cover h-64">
                    @else
                        <div class="w-full h-64 bg-[var(--color-surface)] rounded-lg border border-[var(--color-border)] flex items-center justify-center">
                            <p class="text-[var(--color-text-muted)] text-sm">Tidak ada gambar</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="prose prose-lg max-w-none text-[var(--color-text)]">
                {!! $berita->isi !!}
            </div>
        </div>
    </div>
</div>
@endsection
