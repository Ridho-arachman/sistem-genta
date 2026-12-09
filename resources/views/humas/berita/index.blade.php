@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Daftar Berita</h1>
        <a href="{{ route('humas.berita.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Tambah Berita</a>
    </div>

    <div class="space-y-3">
        @forelse ($beritas as $berita)
            <div class="p-4 border rounded flex justify-between items-center">
                <div>
                    <a href="{{ route('humas.berita.show', $berita) }}" class="text-lg font-semibold hover:underline">{{ $berita->judul }}</a>
                    <p class="text-sm text-gray-600 mt-1">{{ $berita->ringkasan ?? '-' }}</p>
                    <span class="text-xs uppercase font-bold px-2 py-1 rounded border {{ $berita->status === 'published' ? 'border-green-200 text-green-700 bg-green-50' : 'border-orange-200 text-orange-700 bg-orange-50' }}">
                        {{ ucfirst($berita->status) }}
                    </span>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('humas.berita.edit', $berita) }}" class="text-sm text-blue-600 hover:underline">Ubah</a>
                    <form action="{{ route('humas.berita.destroy', $berita) }}" method="POST" onsubmit="return confirm('Yakin?')" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm text-red-600 hover:underline">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-gray-500">Belum ada berita.</p>
        @endforelse
    </div>

    {{ $beritas->links() }}
</div>
@endsection
