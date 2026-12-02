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
                        <div class="flex items-center justify-between gap-2 mt-1" x-show="totalDapurPages > 1">
                            <button type="button" id="dapurPrev" :disabled="dapurPage === 1"
                                    class="px-2 py-1 text-xs border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                                Sebelumnya
                            </button>
                            <span class="text-xs text-[var(--color-text-muted)]" id="dapurPageInfo">1 / 1</span>
                            <button type="button" id="dapurNext" :disabled="dapurPage >= totalDapurPages"
                                    class="px-2 py-1 text-xs border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                                Berikutnya
                            </button>
                        </div>
                    </x-admin::form-field>
                </div>
                <div class="lg:col-span-3">
                    <x-admin::form-field label="CCTV" name="cctv_id" required>
                        <select id="cctv_id" name="cctv_id" class="select select-bordered w-full" required>
                            <option value="">Pilih CCTV</option>
                        </select>
                        <div class="flex items-center justify-between gap-2 mt-1" x-show="totalCctvPages > 1">
                            <button type="button" id="cctvPrev" :disabled="cctvPage === 1"
                                    class="px-2 py-1 text-xs border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                                Sebelumnya
                            </button>
                            <span class="text-xs text-[var(--color-text-muted)]" id="cctvPageInfo">1 / 1</span>
                            <button type="button" id="cctvNext" :disabled="cctvPage >= totalCctvPages"
                                    class="px-2 py-1 text-xs border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                                Berikutnya
                            </button>
                        </div>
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
        const kecamatanByKabupaten = @json($kecamatanByKabupaten);

        const kabupatenSelect = document.getElementById('kabupaten_kota');
        const kecamatanSelect = document.getElementById('kecamatan');
        const dapurSelect = document.getElementById('dapur_id');
        const cctvSelect = document.getElementById('cctv_id');

        // Pagination state
        let dapurPage = 1;
        const dapurPerPage = 5;
        let cctvPage = 1;
        const cctvPerPage = 5;

        const dapurPrevBtn = document.getElementById('dapurPrev');
        const dapurNextBtn = document.getElementById('dapurNext');
        const dapurPageInfo = document.getElementById('dapurPageInfo');
        const cctvPrevBtn = document.getElementById('cctvPrev');
        const cctvNextBtn = document.getElementById('cctvNext');
        const cctvPageInfo = document.getElementById('cctvPageInfo');

        function filterDapurs(kab, kec) {
            return allDapurs.filter(d => {
                if (kab && d.kabupaten_kota !== kab) return false;
                if (kec && d.kecamatan !== kec) return false;
                return true;
            });
        }

        function filterCctvs(kab, kec, dapur) {
            return allCctvs.filter(c => {
                if (kab && c.kabupaten_kota !== kab) return false;
                if (kec && c.kecamatan !== kec) return false;
                if (dapur && c.dapur_id !== dapur) return false;
                return true;
            });
        }

        function renderDapurPagination(filtered) {
            const totalPages = Math.max(1, Math.ceil(filtered.length / dapurPerPage));
            if (dapurPage > totalPages) dapurPage = totalPages;
            const start = (dapurPage - 1) * dapurPerPage;
            const pageItems = filtered.slice(start, start + dapurPerPage);

            dapurSelect.innerHTML = '<option value="">Semua Dapur</option>';
            let foundSelected = false;
            const selected = '{{ old('dapur_id') }}';

            pageItems.forEach(d => {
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
            dapurPrevBtn.disabled = dapurPage === 1;
            dapurNextBtn.disabled = dapurPage >= totalPages;
            dapurPageInfo.textContent = dapurPage + ' / ' + totalPages;

            const dapurPagination = dapurSelect.parentElement.querySelector('.flex.items-center.justify-between.gap-2.mt-1');
            if (dapurPagination) dapurPagination.style.display = totalPages > 1 ? 'flex' : 'none';

            return totalPages;
        }

        function renderCctvPagination(filtered) {
            const totalPages = Math.max(1, Math.ceil(filtered.length / cctvPerPage));
            if (cctvPage > totalPages) cctvPage = totalPages;
            const start = (cctvPage - 1) * cctvPerPage;
            const pageItems = filtered.slice(start, start + cctvPerPage);

            cctvSelect.innerHTML = '<option value="">Pilih CCTV</option>';
            let foundSelected = false;
            const selected = '{{ old('cctv_id', $cctvId) }}';

            pageItems.forEach(c => {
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

            cctvPrevBtn.disabled = cctvPage === 1;
            cctvNextBtn.disabled = cctvPage >= totalPages;
            cctvPageInfo.textContent = cctvPage + ' / ' + totalPages;

            const cctvPagination = cctvSelect.parentElement.querySelector('.flex.items-center.justify-between.gap-2.mt-1');
            if (cctvPagination) cctvPagination.style.display = totalPages > 1 ? 'flex' : 'none';

            return totalPages;
        }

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

            dapurPage = 1;
            cctvPage = 1;
            updateDapurs();
        }

        function updateDapurs() {
            const kab = kabupatenSelect.value;
            const kec = kecamatanSelect.value;
            const filtered = filterDapurs(kab, kec);
            const totalDapurPages = renderDapurPagination(filtered);
            updateCctvs();
            return totalDapurPages;
        }

        function updateCctvs() {
            const kab = kabupatenSelect.value;
            const kec = kecamatanSelect.value;
            const dapur = dapurSelect.value;
            const filtered = filterCctvs(kab, kec, dapur);
            renderCctvPagination(filtered);
        }

        kabupatenSelect.addEventListener('change', updateKecamatan);
        kecamatanSelect.addEventListener('change', () => {
            dapurPage = 1;
            cctvPage = 1;
            updateDapurs();
        });
        dapurSelect.addEventListener('change', () => {
            cctvPage = 1;
            updateCctvs();
        });

        dapurPrevBtn.addEventListener('click', () => {
            if (dapurPage > 1) {
                dapurPage--;
                const kab = kabupatenSelect.value;
                const kec = kecamatanSelect.value;
                renderDapurPagination(filterDapurs(kab, kec));
            }
        });
        dapurNextBtn.addEventListener('click', () => {
            const kab = kabupatenSelect.value;
            const kec = kecamatanSelect.value;
            const filtered = filterDapurs(kab, kec);
            const totalPages = Math.max(1, Math.ceil(filtered.length / dapurPerPage));
            if (dapurPage < totalPages) {
                dapurPage++;
                renderDapurPagination(filtered);
            }
        });
        cctvPrevBtn.addEventListener('click', () => {
            if (cctvPage > 1) {
                cctvPage--;
                const kab = kabupatenSelect.value;
                const kec = kecamatanSelect.value;
                const dapur = dapurSelect.value;
                renderCctvPagination(filterCctvs(kab, kec, dapur));
            }
        });
        cctvNextBtn.addEventListener('click', () => {
            const kab = kabupatenSelect.value;
            const kec = kecamatanSelect.value;
            const dapur = dapurSelect.value;
            const filtered = filterCctvs(kab, kec, dapur);
            const totalPages = Math.max(1, Math.ceil(filtered.length / cctvPerPage));
            if (cctvPage < totalPages) {
                cctvPage++;
                renderCctvPagination(filtered);
            }
        });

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
