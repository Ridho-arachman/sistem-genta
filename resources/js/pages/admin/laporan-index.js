// Halaman daftar laporan: filter pencarian, status, lokasi, dan tanggal
document.addEventListener('alpine:init', () => {
    Alpine.data('laporanFilter', (allRows = [], allKecamatan = {}) => ({
        search: '',
        statusFilter: '',
        filter: {
            kabupaten_kota: '',
            kecamatan: '',
        },
        dateFrom: '',
        dateTo: '',
        allRows,
        allKecamatan,
        filteredRows: [],

        init() {
            this.filteredRows = [...this.allRows];
        },

        get uniqueStatuses() {
            return [...new Set(this.allRows.map((r) => r.status))];
        },

        get kecamatanOptions() {
            const kab = this.filter.kabupaten_kota;
            return kab ? this.allKecamatan[kab] || [] : [];
        },

        getKecamatanOptionsHtml() {
            let html = '<option value="">-- Pilih Kecamatan --</option>';
            for (const kec of this.kecamatanOptions) {
                const selected = this.filter.kecamatan === kec ? 'selected' : '';
                html += `<option value="${kec}" ${selected}>${kec}</option>`;
            }
            return html;
        },

        onKabupatenChange(kab) {
            this.filter.kabupaten_kota = kab;
            this.filter.kecamatan = '';
            this.filterRows();
        },

        get hasActiveFilters() {
            return this.search || this.statusFilter || this.filter.kabupaten_kota || this.filter.kecamatan || this.dateFrom || this.dateTo;
        },

        filterRows() {
            let rows = [...this.allRows];

            if (this.search) {
                const q = this.search.toLowerCase();
                rows = rows.filter(
                    (r) => r.lokasi.toLowerCase().includes(q) || r.pengawas.toLowerCase().includes(q),
                );
            }

            if (this.statusFilter) {
                rows = rows.filter((r) => r.status === this.statusFilter);
            }

            if (this.filter.kabupaten_kota) {
                rows = rows.filter((r) => r.kabupaten_kota === this.filter.kabupaten_kota);
            }
            if (this.filter.kecamatan) {
                rows = rows.filter((r) => r.kecamatan === this.filter.kecamatan);
            }

            if (this.dateFrom) {
                rows = rows.filter((r) => r.date >= this.dateFrom);
            }
            if (this.dateTo) {
                rows = rows.filter((r) => r.date <= this.dateTo);
            }

            this.filteredRows = rows;
        },

        resetFilters() {
            this.search = '';
            this.statusFilter = '';
            this.filter.kabupaten_kota = '';
            this.filter.kecamatan = '';
            this.dateFrom = '';
            this.dateTo = '';
            this.filteredRows = [...this.allRows];
        },

        // Filter reaktif lewat getter; dipanggil dari @change view.
        applyFilters() {
            this.filterRows();
        },
    }));
});
