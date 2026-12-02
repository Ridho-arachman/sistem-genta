// Filter anomali CCTV di sisi client (tanpa reload halaman / tanpa ubah URL)
// Dipakai di halaman admin/cctv-anomalies/index
document.addEventListener('alpine:init', () => {
    Alpine.data('anomalyFilter', (anomalies = [], cctvs = [], kabupatenKotas = []) => ({
        anomalies,
        cctvs,
        kabupatenKotas,

        filter: {
            dapur_id: '',
            kabupaten_kota: '',
            kecamatan: '',
            start_date: '',
            end_date: '',
        },
        search: '',

        page: 1,
        perPage: 10,

        get kabupatenOptions() {
            return this.kabupatenKotas;
        },

        get kecamatanOptions() {
            if (!this.filter.kabupaten_kota) return [];
            const kecs = new Set();
            this.anomalies.forEach((a) => {
                const d = a.cctv?.dapur || {};
                if (d.kabupaten_kota === this.filter.kabupaten_kota && d.kecamatan) {
                    kecs.add(d.kecamatan);
                }
            });
            return Array.from(kecs).sort();
        },

        get dapurOptions() {
            let list = this.anomalies;
            if (this.filter.kabupaten_kota) {
                list = list.filter((a) => {
                    const d = a.cctv?.dapur || {};
                    return d.kabupaten_kota === this.filter.kabupaten_kota;
                });
            }
            if (this.filter.kecamatan) {
                list = list.filter((a) => {
                    const d = a.cctv?.dapur || {};
                    return d.kecamatan === this.filter.kecamatan;
                });
            }
            const seen = new Set();
            const uniq = [];
            list.forEach((a) => {
                const d = a.cctv?.dapur || {};
                if (d.id && !seen.has(String(d.id))) {
                    seen.add(String(d.id));
                    uniq.push({
                        id: String(d.id),
                        nama: d.nama,
                        wilayah: (d.kecamatan ? d.kecamatan + ', ' : '') + (d.kabupaten_kota || ''),
                    });
                }
            });
            return uniq;
        },

        get filteredAnomalies() {
            let list = this.anomalies;

            if (this.filter.dapur_id) {
                list = list.filter((a) => String(a.cctv?.dapur?.id || '') === String(this.filter.dapur_id));
            }
            if (this.filter.kabupaten_kota) {
                list = list.filter((a) => {
                    const d = a.cctv?.dapur || {};
                    return d.kabupaten_kota === this.filter.kabupaten_kota;
                });
            }
            if (this.filter.kecamatan) {
                list = list.filter((a) => {
                    const d = a.cctv?.dapur || {};
                    return d.kecamatan === this.filter.kecamatan;
                });
            }
            if (this.filter.start_date) {
                list = list.filter((a) => {
                    const d = new Date(a.created_at_raw);
                    return d.toISOString().split('T')[0] >= this.filter.start_date;
                });
            }
            if (this.filter.end_date) {
                list = list.filter((a) => {
                    const d = new Date(a.created_at_raw);
                    return d.toISOString().split('T')[0] <= this.filter.end_date;
                });
            }
            if (this.search) {
                const q = this.search.toLowerCase();
                list = list.filter((a) => {
                    const d = a.cctv?.dapur || {};
                    return (
                        String(a.cctv?.display_name || '').toLowerCase().includes(q) ||
                        String(d.nama || '').toLowerCase().includes(q) ||
                        String(a.description || '').toLowerCase().includes(q) ||
                        String(a.admin?.name || '').toLowerCase().includes(q)
                    );
                });
            }
            return list;
        },

        get paginatedAnomalies() {
            const start = (this.page - 1) * this.perPage;
            return this.filteredAnomalies.slice(start, start + this.perPage);
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredAnomalies.length / this.perPage));
        },

        get rangeText() {
            const total = this.filteredAnomalies.length;
            if (total === 0) return '0 laporan';
            const start = (this.page - 1) * this.perPage + 1;
            const end = Math.min(this.page * this.perPage, total);
            return `Menampilkan ${start}–${end} dari ${total} laporan`;
        },

        resetPage() {
            this.page = 1;
        },

        resetFilters() {
            this.filter = { dapur_id: '', kabupaten_kota: '', kecamatan: '', start_date: '', end_date: '' };
            this.search = '';
            this.page = 1;
        },
    }));
});
