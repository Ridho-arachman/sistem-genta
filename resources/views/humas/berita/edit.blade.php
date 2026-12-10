@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8 max-w-2xl">
    <h1 class="text-2xl font-bold mb-6">Ubah Berita</h1>
    <form action="{{ route('humas.berita.update', $berita) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-1">Judul</label>
                <input type="text" name="judul" value="{{ old('judul', $berita->judul) }}" required class="w-full border p-2 rounded">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Slug</label>
                <input type="text" name="slug" value="{{ old('slug', $berita->slug) }}" required class="w-full border p-2 rounded">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Ringkasan</label>
                <textarea name="ringkasan" rows="3" class="w-full border p-2 rounded">{{ old('ringkasan', $berita->ringkasan) }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Isi</label>
                <textarea name="isi" rows="6" class="w-full border p-2 rounded">{{ old('isi', $berita->isi) }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Gambar</label>
                <input type="file" name="gambar" accept="image/*" class="w-full">
                @if ($berita->gambar)
                    <p class="text-xs text-gray-500 mt-1">Gambar: {{ $berita->gambar }}</p>
                @endif
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Status</label>
                <select name="status" class="w-full border p-2 rounded">
                    <option value="draft" {{ old('status', $berita->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="published" {{ old('status', $berita->status) === 'published' ? 'selected' : '' }}>Published</option>
                </select>
            </div>
        </div>
        <div class="mt-6 flex gap-2">
            <a href="{{ route('humas.berita.index') }}" class="px-4 py-2 border rounded hover:bg-gray-100">Batal</a>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Simpan</button>
        </div>
    </form>
</div>
@endsection
