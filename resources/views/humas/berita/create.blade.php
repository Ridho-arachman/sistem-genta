@extends('admin.layouts.app', ['pageTitle' => 'Tambah Berita'])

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

<x-admin::page-heading eyebrow="Humas · Berita" title="Tambah Berita" subtitle="Buat berita baru untuk divisi Humas.">
    <x-slot:actions>
        <a href="{{ route('ruang.humas.berita.index') }}"
           class="btn btn-secondary">Kembali</a>
    </x-slot:actions>
</x-admin::page-heading>

<div class="max-w-3xl mx-auto">
    <form method="POST" action="{{ route('ruang.humas.berita.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <x-admin::panel title="Data Berita" icon="newspaper">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Judul --}}
                <x-admin::form-field label="Judul" name="judul" required>
                    <input id="judul" type="text" name="judul"
                           value="{{ old('judul') }}" required
                           class="input input-bordered w-full pl-3"
                           placeholder="Masukkan judul berita">
                </x-admin::form-field>

                {{-- Slug --}}
                <x-admin::form-field label="Slug" name="slug" required hint="Diisi otomatis dari judul, boleh diubah">
                    <input id="slug" type="text" name="slug"
                           value="{{ old('slug') }}" required
                           class="input input-bordered w-full pl-3 font-mono text-xs"
                           placeholder="contoh-contoh-berita">
                </x-admin::form-field>

                {{-- Ringkasan --}}
                <x-admin::form-field label="Ringkasan" name="ringkasan">
                    <textarea id="ringkasan" name="ringkasan"
                              rows="3"
                              class="textarea textarea-bordered w-full pl-3"
                              placeholder="Ringkasan singkat berita">{{ old('ringkasan') }}</textarea>
                </x-admin::form-field>

                {{-- Status --}}
                <x-admin::form-field label="Status" name="status" required>
                    <select id="status" name="status" required class="select select-bordered w-full">
                        <option value="draft" {{ old('status', 'draft') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="published" {{ old('status') === 'published' ? 'selected' : '' }}>Published</option>
                    </select>
                </x-admin::form-field>

                {{-- Published At --}}
                <x-admin::form-field label="Published At" name="published_at" hint="Kosongkan jika status draft">
                    <input id="published_at" type="datetime-local" name="published_at"
                           value="{{ old('published_at') }}"
                           class="input input-bordered w-full pl-3">
                </x-admin::form-field>

                {{-- Isi (Quill) --}}
                <div class="lg:col-span-2">
                    <x-admin::form-field label="Isi (Quill)" name="isi">
                        <textarea id="isi" name="isi"
                                  rows="12"
                                  class="textarea textarea-bordered w-full pl-3 font-mono text-sm"
                                  placeholder="Isi berita dalam format Quill...">{{ old('isi') }}</textarea>
                        <p class="text-[11px] text-[var(--color-text-muted)] mt-1">Masukkan isi berita. Format Quill diterima.</p>
                    </x-admin::form-field>
                </div>

                {{-- Gambar --}}
                <div class="lg:col-span-2">
                    <x-admin::form-field label="Gambar" name="gambar" hint="JPG, JPEG, PNG, WEMP. Maks 2MB. Disimpan di storage publik.">
                        <input id="gambar" type="file" name="gambar"
                               accept="image/jpeg,image/png,image/webp"
                               class="file-input file-input-bordered w-full">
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
                <span>Simpan Berita</span>
            </button>
        </div>
    </form>
</div>
@endsection
