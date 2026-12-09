@extends('admin.layouts.app', ['pageTitle' => 'Edit Berita'])

@section('page_content')
@push('styles')
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet" />
@endpush

@push('scripts')
<script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
<script>
    new Quill('#isi', { theme: 'snow' });
</script>
@endpush

<x-admin::page-heading eyebrow="Humas · Berita" title="Edit Berita" subtitle="Ubah data berita {{ $berita->judul }}.">
    <x-slot:actions>
        <a href="{{ route('ruang.humas.berita.index') }}"
           class="btn btn-secondary">Kembali</a>
    </x-slot:actions>
</x-admin::page-heading>

<div class="max-w-3xl mx-auto">
    <form method="POST" action="{{ route('ruang.humas.berita.update', $berita) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf @method('PUT')

        <x-admin::panel title="Data Berita" icon="pencil">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Judul --}}
                <x-admin::form-field label="Judul" name="judul" required>
                    <input id="judul" type="text" name="judul"
                           value="{{ old('judul', $berita->judul) }}" required
                           class="input input-bordered w-full pl-3"
                           placeholder="Masukkan judul berita">
                </x-admin::form-field>

                {{-- Slug --}}
                <x-admin::form-field label="Slug" name="slug" required hint="Diisi otomatis dari judul, harus unik">
                    <input id="slug" type="text" name="slug"
                           value="{{ old('slug', $berita->slug) }}" required
                           class="input input-bordered w-full pl-3 font-mono text-xs"
                           placeholder="contoh-contoh-berita">
                </x-admin::form-field>

                {{-- Ringkasan --}}
                <x-admin::form-field label="Ringkasan" name="ringkasan">
                    <textarea id="ringkasan" name="ringkasan"
                              rows="3"
                              class="textarea textarea-bordered w-full pl-3">{{ old('ringkasan', $berita->ringkasan) }}</textarea>
                </x-admin::form-field>

                {{-- Status --}}
                <x-admin::form-field label="Status" name="status" required>
                    <select id="status" name="status" required class="select select-bordered w-full">
                        <option value="draft" {{ old('status', $berita->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="published" {{ old('status', $berita->status) === 'published' ? 'selected' : '' }}>Published</option>
                    </select>
                </x-admin::form-field>

                {{-- Published At --}}
                <x-admin::form-field label="Published At" name="published_at" hint="Kosongkan jika status draft">
                    <input id="published_at" type="datetime-local" name="published_at"
                           value="{{ old('published_at', $berita->published_at?->format('Y-m-d\H:i')) }}"
                           class="input input-bordered w-full pl-3">
                </x-admin::form-field>

                {{-- Isi (Quill) --}}
                <div class="lg:col-span-2">
                    <x-admin::form-field label="Isi (Quill)" name="isi">
                        <textarea id="isi" name="isi"
                                  rows="12"
                                  class="textarea textarea-bordered w-full pl-3 font-mono text-sm">{{ old('isi', $berita->isi) }}</textarea>
                        <p class="text-[11px] text-[var(--color-text-muted)] mt-1">Masukkan isi berita. Format Quill diterima.</p>
                    </x-admin::form-field>
                </div>

                {{-- Gambar --}}
                <div class="lg:col-span-2">
                    <x-admin::form-field label="Gambar" name="gambar" hint="JPG, JPEG, PNG, WEMP. Maks 2MB. Kosongkan untuk tetap gunakan gambar lama.">
                        <input id="gambar" type="file" name="gambar"
                               accept="image/jpeg,image/png,image/webp"
                               class="file-input file-input-bordered w-full">
                        @if ($berita->gambar)
                            <div class="mt-2">
                                <p class="text-xs text-[var(--color-text-muted)]">Gambar saat ini:</p>
                                <img src="{{ Storage::url($berita->gambar) }}"
                                     alt="{{ $berita->judul }}"
                                     class="max-w-xs max-h-40 rounded border border-[var(--color-border)]">
                            </div>
                        @endif
                        @if ($errors->has('gambar'))
                            <p class="text-xs text-[#EF4444] mt-1">{{ $errors->first('gambar') }}</p>
                        @endif
                    </x-admin::form-field>
                </div>
            </div>
        </x-admin::panel>

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary">
                <x-heroicon name="save" class="w-4 h-4" />
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>
</div>
@endsection
