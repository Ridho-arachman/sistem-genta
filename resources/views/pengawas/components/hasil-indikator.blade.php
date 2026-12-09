@props(['namaIndikator'])

<div class="space-y-3 pt-2 border-t border-[var(--color-border)]">
    <h3 class="font-medium text-[var(--color-secondary)]">{{ $namaIndikator }} <span class="text-red-500">*</span></h3>
    <input type="hidden" name="kategori[]" value="{{ $namaIndikator }}">
    
    {{-- Select Hasil --}}
    <div class="mt-3">
        <select name="hasil[]" class="select select-bordered w-full" required>
            <option value="">-- Pilih Hasil --</option>
            <option value="sesuai_standar">Sesuai standar</option>
            <option value="perlu_perbaikan">Perlu perbaikan</option>
            <option value="temuan_kritis">Temuan kritis</option>
        </select>
    </div>
</div>