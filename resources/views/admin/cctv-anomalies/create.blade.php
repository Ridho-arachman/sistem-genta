@extends('admin.layouts.app', ['pageTitle' => 'Buat Laporan Anomali CCTV'])

@section('page_content')

    <x-admin::page-heading title="Laporan Anomali CCTV" subtitle="Laporkan kejadian anomali pada kamera CCTV" />

    <form novalidate method="POST" action="{{ route('admin.cctv-anomalies.store') }}" class="space-y-6">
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
                        <div class="custom-dropdown relative" id="dapurDropdown" x-data="{ open: false }">
                            <button type="button"
                                    class="select select-bordered w-full flex items-center justify-between"
                                    @click="open = !open"
                                    :aria-expanded="open">
                                <span id="dapurDisplay">{{ old('dapur_id') ? 'Dapur dipilih' : 'Pilih Dapur' }}</span>
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </button>
                            <input type="hidden" id="dapur_id" name="dapur_id" value="{{ old('dapur_id') }}">

                            <div x-show="open"
                                 x-transition
                                 @click.outside="open = false"
                                 class="absolute z-10 mt-1 w-full bg-white border border-[var(--color-border)] rounded-lg shadow-lg">
                                <div class="max-h-60 overflow-y-auto p-1" id="dapurOptions">
                                    <!-- options injected by JS -->
                                </div>
                                <div class="flex items-center justify-between gap-2 p-2 border-t bg-[var(--color-surface)]"
                                     id="dapurPagination">
                                    <button type="button" id="dapurPrev"
                                            class="px-2 py-1 text-xs border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                                        Sebelumnya
                                    </button>
                                    <span class="text-xs text-[var(--color-text-muted)]" id="dapurPageInfo">1 / 1</span>
                                    <button type="button" id="dapurNext"
                                            class="px-2 py-1 text-xs border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                                        Berikutnya
                                    </button>
                                </div>
                            </div>
                        </div>
                    </x-admin::form-field>
                </div>
                <div class="lg:col-span-3">
                    <x-admin::form-field label="CCTV" name="cctv_id" required>
                        <div class="custom-dropdown relative" id="cctvDropdown" x-data="{ open: false }">
                            <button type="button"
                                    class="select select-bordered w-full flex items-center justify-between"
                                    @click="open = !open"
                                    :aria-expanded="open">
                                <span id="cctvDisplay">{{ old('cctv_id', $cctvId) ? 'CCTV dipilih' : 'Pilih CCTV' }}</span>
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </button>
                            <input type="hidden" id="cctv_id" name="cctv_id" value="{{ old('cctv_id', $cctvId) }}" required>

                            <div x-show="open"
                                 x-transition
                                 @click.outside="open = false"
                                 class="absolute z-10 mt-1 w-full max-h-[calc(100vh-250px)] overflow-y-auto bg-white border border-[var(--color-border)] rounded-lg shadow-lg">
                                <div class="max-h-60 overflow-y-auto p-1" id="cctvOptions">
                                    <!-- options injected by JS -->
                                </div>
                                <div class="flex items-center justify-between gap-2 p-2 border-t bg-[var(--color-surface)] pb-1"
                                     id="cctvPagination">
                                    <button type="button" id="cctvPrev"
                                            class="px-2 py-1 text-xs border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                                        Sebelumnya
                                    </button>
                                    <span class="text-xs text-[var(--color-text-muted)]" id="cctvPageInfo">1 / 1</span>
                                    <button type="button" id="cctvNext"
                                            class="px-2 py-1 text-xs border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] disabled:opacity-50 disabled:cursor-not-allowed">
                                        Berikutnya
                                    </button>
                                </div>
                            </div>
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

        <div class="flex flex-wrap gap-3 border-t border-[var(--color-border)] pt-4 pb-20">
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

        // Pagination state
        let dapurPage = 1;
        const dapurPerPage = 5;
        let cctvPage = 1;
        const cctvPerPage = 5;

        const dapurPrevBtn = document.getElementById('dapurPrev');
        const dapurNextBtn = document.getElementById('dapurNext');
        const dapurPageInfo = document.getElementById('dapurPageInfo');
        const dapurPagination = document.getElementById('dapurPagination');
        const cctvPrevBtn = document.getElementById('cctvPrev');
        const cctvNextBtn = document.getElementById('cctvNext');
        const cctvPageInfo = document.getElementById('cctvPageInfo');
        const cctvPagination = document.getElementById('cctvPagination');

        const dapurHidden = document.getElementById('dapur_id');
        const cctvHidden = document.getElementById('cctv_id');
        const dapurDisplay = document.getElementById('dapurDisplay');
        const cctvDisplay = document.getElementById('cctvDisplay');

        // Preselect from old input
        const oldDapur = '{{ old('dapur_id') }}';
        const oldCctv = '{{ old('cctv_id', $cctvId) }}';
        if (oldDapur) dapurHidden.value = oldDapur;
        if (oldCctv) cctvHidden.value = oldCctv;

        // Display label for selected dapur
        const selectedDapurObj = oldDapur ? allDapurs.find(d => d.id === oldDapur) : null;
        if (selectedDapurObj) dapurDisplay.textContent = selectedDapurObj.nama;

        // Display label for selected cctv
        const selectedCctvObj = oldCctv ? allCctvs.find(c => c.id === oldCctv) : null;
        if (selectedCctvObj) cctvDisplay.textContent = selectedCctvObj.label + ' (' + selectedCctvObj.dapur_name + ')';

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

        function renderDapurOptions(filtered) {
            const totalPages = Math.max(1, Math.ceil(filtered.length / dapurPerPage));
            if (dapurPage > totalPages) dapurPage = totalPages;
            const start = (dapurPage - 1) * dapurPerPage;
            const pageItems = filtered.slice(start, start + dapurPerPage);
            const container = document.getElementById('dapurOptions');
            container.innerHTML = '';

            const selectedId = dapurHidden.value;

            pageItems.forEach(d => {
                const div = document.createElement('div');
                div.className = 'px-4 py-2 text-sm hover:bg-[var(--color-primary)]/10 cursor-pointer' +
                    (d.id === selectedId ? ' bg-[var(--color-primary)]/10 text-[var(--color-primary)] font-medium' : '');
                div.textContent = d.nama;
                div.onclick = () => {
                    dapurHidden.value = d.id;
                    dapurDisplay.textContent = d.nama;
                    document.getElementById('dapurDropdown').__x.data.open = false;
                    updateCctvs();
                };
                container.appendChild(div);
            });

            dapurPrevBtn.disabled = dapurPage === 1;
            dapurNextBtn.disabled = dapurPage >= totalPages;
            dapurPageInfo.textContent = dapurPage + ' / ' + totalPages;
            dapurPagination.style.display = totalPages > 1 ? 'flex' : 'none';

            return totalPages;
        }

        function renderCctvOptions(filtered) {
            const totalPages = Math.max(1, Math.ceil(filtered.length / cctvPerPage));
            if (cctvPage > totalPages) cctvPage = totalPages;
            const start = (cctvPage - 1) * cctvPerPage;
            const pageItems = filtered.slice(start, start + cctvPerPage);
            const container = document.getElementById('cctvOptions');
            container.innerHTML = '';

            const selectedId = cctvHidden.value;

            pageItems.forEach(c => {
                const div = document.createElement('div');
                div.className = 'px-4 py-2 text-sm hover:bg-[var(--color-primary)]/10 cursor-pointer' +
                    (c.id === selectedId ? ' bg-[var(--color-primary)]/10 text-[var(--color-primary)] font-medium' : '');
                div.textContent = c.label + ' (' + c.dapur_name + ')';
                div.onclick = () => {
                    cctvHidden.value = c.id;
                    cctvDisplay.textContent = c.label + ' (' + c.dapur_name + ')';
                    document.getElementById('cctvDropdown').__x.data.open = false;
                };
                container.appendChild(div);
            });

            cctvPrevBtn.disabled = cctvPage === 1;
            cctvNextBtn.disabled = cctvPage >= totalPages;
            cctvPageInfo.textContent = cctvPage + ' / ' + totalPages;
            cctvPagination.style.display = totalPages > 1 ? 'flex' : 'none';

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
            const totalDapurPages = renderDapurOptions(filtered);

            // Reset CCTV when dapur filter changes
            cctvHidden.value = '';
            cctvDisplay.textContent = 'Pilih CCTV';
            updateCctvs();

            return totalDapurPages;
        }

        function updateCctvs() {
            const kab = kabupatenSelect.value;
            const kec = kecamatanSelect.value;
            const dapur = dapurHidden.value;
            const filtered = filterCctvs(kab, kec, dapur);
            renderCctvOptions(filtered);
        }

        kabupatenSelect.addEventListener('change', updateKecamatan);
        kecamatanSelect.addEventListener('change', () => {
            dapurPage = 1;
            cctvPage = 1;
            updateDapurs();
        });

        // Pagination buttons
        dapurPrevBtn.addEventListener('click', () => {
            if (dapurPage > 1) {
                dapurPage--;
                const kab = kabupatenSelect.value;
                const kec = kecamatanSelect.value;
                renderDapurOptions(filterDapurs(kab, kec));
            }
        });
        dapurNextBtn.addEventListener('click', () => {
            const kab = kabupatenSelect.value;
            const kec = kecamatanSelect.value;
            const filtered = filterDapurs(kab, kec);
            const totalPages = Math.max(1, Math.ceil(filtered.length / dapurPerPage));
            if (dapurPage < totalPages) {
                dapurPage++;
                renderDapurOptions(filtered);
            }
        });
        cctvPrevBtn.addEventListener('click', () => {
            if (cctvPage > 1) {
                cctvPage--;
                const kab = kabupatenSelect.value;
                const kec = kecamatanSelect.value;
                const dapur = dapurHidden.value;
                renderCctvOptions(filterCctvs(kab, kec, dapur));
            }
        });
        cctvNextBtn.addEventListener('click', () => {
            const kab = kabupatenSelect.value;
            const kec = kecamatanSelect.value;
            const dapur = dapurHidden.value;
            const filtered = filterCctvs(kab, kec, dapur);
            const totalPages = Math.max(1, Math.ceil(filtered.length / cctvPerPage));
            if (cctvPage < totalPages) {
                cctvPage++;
                renderCctvOptions(filtered);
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
            const oldDapurVal = '{{ old('dapur_id') }}';
            if (oldDapurVal) dapurHidden.value = oldDapurVal;
            updateCctvs();
        } else {
            updateDapurs();
            updateCctvs();
        }
    </script>

@endsection
