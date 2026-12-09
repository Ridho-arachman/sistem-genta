@extends('organisasi.layouts.app', ['pageTitle' => 'Ubah Unit'])

@section('content')
<x-admin::page-heading title="Ubah Unit Organisasi" subtitle="Perbarui data unit: {{ $unit->nama }}">
    <x-slot:actions>
        <a href="{{ route('organisasi.unit.index') }}" class="btn btn-secondary">
            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            <span>Kembali</span>
        </a>
    </x-slot:actions>
</x-admin::page-heading>

<x-admin::panel>
    <form action="{{ route('organisasi.unit.update', $unit) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Nama Unit <span class="text-[var(--color-error)]">*</span></label>
                <input type="text" name="nama" value="{{ old('nama', $unit->nama) }}"
                       class="input input-bordered text-sm {{ $errors->has('nama') ? 'border-[var(--color-error)]' : '' }}" required>
                @if ($errors->has('nama'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('nama') }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Tipe Unit <span class="text-[var(--color-error)]">*</span></label>
                <select name="tipe" class="select select-bordered text-sm {{ $errors->has('tipe') ? 'border-[var(--color-error)]' : '' }}" required>
                    <option value="pembina" {{ old('tipe', $unit->tipe) === 'pembina' ? 'selected' : '' }}>Pembina</option>
                    <option value="pelaksana" {{ old('tipe', $unit->tipe) === 'pelaksana' ? 'selected' : '' }}>Pelaksana</option>
                    <option value="pendukung" {{ old('tipe', $unit->tipe) === 'pendukung' ? 'selected' : '' }}>Pendukung</option>
                </select>
                @if ($errors->has('tipe'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('tipe') }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Unit Induk</label>
                <select name="parent_id" class="select select-bordered text-sm {{ $errors->has('parent_id') ? 'border-[var(--color-error)]' : '' }}">
                    <option value="">-- Tidak Ada (Root) --</option>
                    @foreach ($units as $parent)
                        <option value="{{ $parent->id }}" {{ old('parent_id', $unit->parent_id) === $parent->id ? 'selected' : '' }}>
                            {{ str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $parent->depth()) }}{{ $parent->nama }}
                        </option>
                    @endforeach
                </select>
                @if ($errors->has('parent_id'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('parent_id') }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Urutan</label>
                <input type="number" name="urutan" value="{{ old('urutan', $unit->urutan ?? 0) }}"
                       class="input input-bordered text-sm {{ $errors->has('urutan') ? 'border-[var(--color-error)]' : '' }}" placeholder="0">
                @if ($errors->has('urutan'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('urutan') }}</p>
                @endif
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <label class="text-sm font-medium text-[var(--color-secondary)]">Keterangan</label>
            <textarea name="keterangan" rows="3"
                      class="textarea textarea-bordered text-sm {{ $errors->has('keterangan') ? 'border-[var(--color-error)]' : '' }}">{{ old('keterangan', $unit->keterangan) }}</textarea>
            @if ($errors->has('keterangan'))
                <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('keterangan') }}</p>
            @endif
        </div>

        <div class="flex justify-end gap-2 mt-6">
            <a href="{{ route('organisasi.unit.show', $unit) }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</x-admin::panel>
@endsection
