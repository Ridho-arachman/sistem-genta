@extends('admin.layouts.app', ['pageTitle' => 'Manajemen Berita'])

@section('page_content')
<x-admin::page-heading eyebrow="Humas · Berita" title="Manajemen Berita" subtitle="Kelola berita dan informasi divisi Humas.">
    <x-slot:actions>
        <a href="{{ route('ruang.humas.berita.create') }}"
           class="btn btn-primary">
            <x-heroicon name="plus" class="w-4 h-4" />
            <span>Tambah Berita</span>
        </a>
    </x-slot:actions>
</x-admin::page-heading>

<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
    <form method="GET" action="{{ route('ruang.humas.berita.index') }}"
          class="flex flex-col lg:flex-row gap-3 w-full lg:w-auto">
        <select name="status" id="status"
                class="select select-bordered text-sm w-full lg:w-48"
                onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="published" {{ $status === 'published' ? 'selected' : '' }}>Published</option>
        </select>
    </form>
</div>

@if ($beritas->count())
    <div class="overflow-x-auto">
        <table class="table w-full">
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Slug</th>
                    <th>Penulis</th>
                    <th class="text-center">Status</th>
                    <th class="text-right">Published At</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($beritas as $berita)
                    <tr>
                        <td class="font-medium">{{ $berita->judul }}</td>
                        <td class="text-xs text-[var(--color-text-muted)] font-mono">{{ $berita->slug }}</td>
                        <td>{{ $berita->author?->name ?? '-' }}</td>
                        <td class="text-center">
                            <span class="badge {{ $berita->status === 'published' ? 'badge-success' : 'badge-warning' }}">
                                {{ ucfirst($berita->status) }}
                            </span>
                        </td>
                        <td class="text-right text-xs text-[var(--color-text-muted)]">
                            {{ $berita->published_at ? $berita->published_at->format('d M Y H:i') : '-' }}
                        </td>
                        <td class="text-right">
                            <div class="flex items-center gap-2 justify-end">
                                <a href="{{ route('ruang.humas.berita.edit', $berita) }}"
                                   class="btn btn-xs btn-outline">
                                    <x-heroicon name="pencil" class="w-3 h-3" />
                                </a>
                                <button type="button"
                                        @click="$dispatch('delete-berita', { url: '{{ route('ruang.humas.berita.destroy', $berita) }}', name: '{{ $berita->judul }}' })"
                                        class="btn btn-xs btn-error"
                                        title="Hapus {{ $berita->judul }}">
                                    <x-heroicon name="trash" class="w-3 h-3" />
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-6">
        <div class="text-xs text-[var(--color-text-muted)]">
            Menampilkan {{ $beritas->firstItem() }}–{{ $beritas->lastItem() }} dari {{ $beritas->total() }} berita
        </div>
        {{ $beritas->links() }}
    </div>
@else
    <x-admin::empty-state title="Belum Ada Berita" message="Buat berita pertama untuk divisi Humas.">
        <x-slot:action>
            <a href="{{ route('ruang.humas.berita.create') }}" class="btn btn-primary mt-4 inline-block">Buat Berita</a>
        </x-slot:action>
    </x-admin::empty-state>
@endif

<x-admin::confirm-modal event="delete-berita" title="Hapus Berita" confirm-label="Hapus" confirm-class="btn btn-error" method="DELETE">
    <x-slot:icon>
        <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
    </x-slot:icon>
    <x-slot:description>
        Hapus berita <span x-text="name" class="font-semibold"></span>? Berita akan dipindahkan ke arsip dan dapat dipulihkan kembali.
    </x-slot:description>
</x-admin::confirm-modal>
@endsection
