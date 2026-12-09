@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8 max-w-3xl">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">{{ $berita->judul }}</h1>
        <a href="{{ route('humas.berita.index') }}" class="px-4 py-2 border rounded hover:bg-gray-100">Kembali</a>
    </div>

    <div class="flex gap-2 mb-6">
        <span class="text-xs uppercase font-bold px-2 py-1 rounded border {{ $berita->status === 'published' ? 'border-green-200 text-green-700 bg-green-50' : 'border-orange-200 text-orange-700 bg-orange-50' }}">
            {{ ucfirst($berita->status) }}
        </span>
        @if ($berita->published_at)
            <span class="text-xs text-gray-500">{{ $berita->published_at->format('d M Y H:i') }}</span>
        @endif
    </div>

    @if ($berita->gambar)
        <img src="{{ Storage::url($berita->gambar) }}" alt="{{ $berita->judul }}" class="w-full max-w-md rounded mb-6 border">
    @endif

    <div class="prose max-w-none">{{ $berita->isi }}</div>

    <div class="mt-8 pt-6 border-t text-sm text-gray-500 flex justify-between">
        <span>Ditulis oleh: {{ $berita->author->name ?? '-' }}</span>
        <span>Dibuat: {{ $berita->created_at?->format('d M Y H:i') ?? '-' }}</span>
    </div>
</div>
@endsection
