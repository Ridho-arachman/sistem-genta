@extends('admin.layouts.app', ['pageTitle' => 'Buat Laporan Anomali CCTV'])

@section('page_content')

    <x-admin::page-heading title="Laporan Anomali CCTV" subtitle="Laporkan kejadian anomali pada kamera CCTV" />

    <form method="POST" action="{{ route('admin.cctv-anomalies.store') }}" class="space-y-6">
        @csrf

        <x-admin::panel title="Data Anomali" icon="warning">

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-1">
                    <x-admin::form-field label="Kabupaten / Kota" name="kabupaten_kota">
                        <select id="kabupaten_kota" name="kabupaten_kota" class="select select-bordered w-full">
                            <option value="">Semua Kabupaten/Kota</option>
                            @foreach ($kabupatenKotas as $kab)
                                <option value="{{ $kab }}" {{ old('kabupaten_kota') == $kab ? 'selected' : '' }}>{{ $kab }}</option>
                            @endforeach
                        </select>
                    </x-admin::form-field>
                </div>
                <div class="lg:col-span-1">
                    <x-admin::form-field label="Kecamatan" name="kecamatan">
                        <select id="kecamatan" name="kecamatan" class="select select-bordered w-full">
                            <option value="">Semua Kecamatan</option>
                        </select>
                    </x-admin::form-field>
                </div>
                <div class="lg:col-span-1">
                    <x-admin::form-field label="Dapur" name="dapur_id">
                        <select id="dapur_id" name="dapur_id" class="select select-bordered w-full">
                            <option value="">Semua Dapur</option>
                        </select>
                    </x-admin::form-field>
                </div>
                <div class="lg:col-span-1">
                    <x-admin::form-field label="CCTV" name="cctv_id" required>
                        <select id="cctv_id" name="cctv_id" class="select select-bordered w-full" required>
                            <option value="">Pilih CCTV</option>
                        </select>
                    </x-admin::form-field>
                </div>
            </div>

            <div class="lg:col-span-2">
                <x-admin::form-field label="Deskripsi Anomali" name="description" required>
                    <textarea id="description" name="description" required rows="4" class="textarea textarea-bordered w-full" placeholder="Jelaskan anomali yang terdeteksi...">{{ old('description') }}</textarea>
                </x-admin::form-field>
            </div>

        </x-admin::panel>

        <div class="flex flex-wrap gap-3 border-t border-[var(--color-border)] pt-4">
            <button type="submit" class="btn btn-primary">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                <span>Kirim Laporan</span>
            </button>
            <a href="{{ route('admin.cctv-anomalies.index') }}" class="btn btn-secondary">
                <span>Batal</span>
            </a>
        </div>
    </form>

    <script>
        const allCctvs = @js($cctvs);
        const allDapurs = @js($dapurs);
        const kecamatanByKabupaten = @json(config('banten.kecamatan'));

        const kabupatenSelect = document.getElementById('kabupaten_kota');
        const kecamatanSelect = document.getElementById('kecamatan');
        const dapurSelect = document.getElementById('dapur_id');
        const cctvSelect = document.getElementById('cctv_id');

        function updateKecamatan() {
            const kab = kabupatenSelect.value;
            kecamatanSelect.innerHTML = '<option value="">Semua Kecamatan</option>';
            if (kab && kecamatanByKabupaten[kab]) {
                kecamatanByKabupaten[kab].forEach(kec => {
                    const opt = document.createElement('option');
                    opt.value = kec;
                    opt.textContent = kec;
                    kecamatanSelect.appendChild(opt);
                });
            }
            kecamatanSelect.value = '';
            dapurSelect.innerHTML = '<option value="">Semua Dapur</option>';
            dapurSelect.value = '';
            updateCctvs();
        }

        function updateDapurs() {
            const kab = kabupatenSelect.value;
            const kec = kecamatanSelect.value;
            const selected = '{{ old('dapur_id') }}';

            dapurSelect.innerHTML = '<option value="">Semua Dapur</option>';
            let foundSelected = false;

            allDapurs.forEach(d => {
                if (kab && d.kabupaten_kota !== kab) return;
                if (kec && d.kecamatan !== kec) return;
                const opt = document.createElement('option');
                opt.value = d.id;
                opt.textContent = d.nama;
                if (d.id === selected) {
                    opt.selected = true;
                    foundSelected = true;
                }
                dapurSelect.appendChild(opt);
            });

            if (!foundSelected && selected) {
                const opt = document.createElement('option');
                opt.value = selected;
                opt.textContent = 'Terpilih (di luar filter saat ini)';
                opt.selected = true;
                dapurSelect.appendChild(opt);
            }

            dapurSelect.value = selected || '';
            updateCctvs();
        }

        function updateCctvs() {
            const kab = kabupatenSelect.value;
            const kec = kecamatanSelect.value;
            const dapur = dapurSelect.value;
            const selected = '{{ old('cctv_id', $cctvId) }}';

            cctvSelect.innerHTML = '<option value="">Pilih CCTV</option>';
            let foundSelected = false;

            allCctvs.forEach(c => {
                if (kab && c.kabupaten_kota !== kab) return;
                if (kec && c.kecamatan !== kec) return;
                if (dapur && c.dapur_id !== dapur) return;
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = c.label + ' (' + c.dapur_name + ')';
                if (c.id === selected) {
                    opt.selected = true;
                    foundSelected = true;
                }
                cctvSelect.appendChild(opt);
            });

            if (!foundSelected && selected) {
                const opt = document.createElement('option');
                opt.value = selected;
                opt.textContent = 'Terpilih (di luar filter saat ini)';
                opt.selected = true;
                cctvSelect.appendChild(opt);
            }
        }

        kabupatenSelect.addEventListener('change', updateKecamatan);
        kecamatanSelect.addEventListener('change', updateDapurs);
        dapurSelect.addEventListener('change', updateCctvs);

        // Init: preset kabupaten from old input
        const oldKab = '{{ old('kabupaten_kota') }}';
        if (oldKab) {
            kabupatenSelect.value = oldKab;
            updateKecamatan();
            const oldKec = '{{ old('kecamatan') }}';
            if (oldKec) kecamatanSelect.value = oldKec;
            updateDapurs();
            const oldDapur = '{{ old('dapur_id') }}';
            if (oldDapur) dapurSelect.value = oldDapur;
            updateCctvs();
        } else {
            updateCctvs();
        }
    </script>

@endsection
