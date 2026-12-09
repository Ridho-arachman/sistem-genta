@extends('organisasi.layouts.app', ['pageTitle' => 'Ubah Program'])

@section('content')
<x-admin::page-heading title="Ubah Program Pembinaan" subtitle="Perbarui data program: {{ $program->nama }}">
    <x-slot:actions>
        <a href="{{ route('organisasi.program.index') }}" class="btn btn-secondary">
            <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
            <span>Kembali</span>
        </a>
    </x-slot:actions>
</x-admin::page-heading>

<x-admin::panel>
    <form action="{{ route('organisasi.program.update', $program) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Nama Program <span class="text-[var(--color-error)]">*</span></label>
                <input type="text" name="nama" value="{{ old('nama', $program->nama) }}"
                       class="input input-bordered text-sm {{ $errors->has('nama') ? 'border-[var(--color-error)]' : '' }}" required>
                @if ($errors->has('nama'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('nama') }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Unit Organisasi <span class="text-[var(--color-error)]">*</span></label>
                <select name="unit_id" class="select select-bordered text-sm {{ $errors->has('unit_id') ? 'border-[var(--color-error)]' : '' }}" required>
                    <option value="">-- Pilih Unit --</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" {{ old('unit_id', $program->unit_id) === $unit->id ? 'selected' : '' }}>
                            {{ str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $unit->depth()) }}{{ $unit->nama }}
                        </option>
                    @endforeach
                </select>
                @if ($errors->has('unit_id'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('unit_id') }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Pembina <span class="text-[var(--color-error)]">*</span></label>
                <input type="text" name="pembina" value="{{ old('pembina', $program->pembina) }}"
                       class="input input-bordered text-sm {{ $errors->has('pembina') ? 'border-[var(--color-error)]' : '' }}" required>
                @if ($errors->has('pembina'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('pembina') }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Periode Mulai <span class="text-[var(--color-error)]">*</span></label>
                <input type="date" name="periode_mulai" value="{{ old('periode_mulai', $program->periode_mulai?->format('Y-m-d')) }}"
                       class="input input-bordered text-sm {{ $errors->has('periode_mulai') ? 'border-[var(--color-error)]' : '' }}" required>
                @if ($errors->has('periode_mulai'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('periode_mulai') }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Periode Selesai <span class="text-[var(--color-error)]">*</span></label>
                <input type="date" name="periode_selesai" value="{{ old('periode_selesai', $program->periode_selesai?->format('Y-m-d')) }}"
                       class="input input-bordered text-sm {{ $errors->has('periode_selesai') ? 'border-[var(--color-error)]' : '' }}" required>
                @if ($errors->has('periode_selesai'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('periode_selesai') }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Status <span class="text-[var(--color-error)]">*</span></label>
                <select name="status" class="select select-bordered text-sm {{ $errors->has('status') ? 'border-[var(--color-error)]' : '' }}" required>
                    <option value="draft" {{ old('status', $program->status) === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="berjalan" {{ old('status', $program->status) === 'berjalan' ? 'selected' : '' }}>Berjalan</option>
                    <option value="selesai" {{ old('status', $program->status) === 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
                @if ($errors->has('status'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('status') }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2 md:col-span-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Deskripsi</label>
                <textarea name="deskripsi" rows="3"
                          class="textarea textarea-bordered text-sm {{ $errors->has('deskripsi') ? 'border-[var(--color-error)]' : '' }}">{{ old('deskripsi', $program->deskripsi) }}</textarea>
                @if ($errors->has('deskripsi'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('deskripsi') }}</p>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium text-[var(--color-secondary)]">Target Sasaran</label>
                <input type="number" name="target_sasaran" value="{{ old('target_sasaran', $program->target_sasaran) }}"
                       class="input input-bordered text-sm {{ $errors->has('target_sasaran') ? 'border-[var(--color-error)]' : '' }}" placeholder="Contoh: 100">
                @if ($errors->has('target_sasaran'))
                    <p class="text-[11px] text-[var(--color-error)]">{{ $errors->first('target_sasaran') }}</p>
                @endif
            </div>
        </div>

        <div class="flex justify-end gap-2 mt-6">
            <a href="{{ route('organisasi.program.show', $program) }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</x-admin::panel>
@endsection
