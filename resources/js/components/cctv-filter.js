// Filter CCTV di sisi client (tanpa reload halaman / tanpa ubah URL)
// Dipakai di halaman admin/cctvs/index
document.addEventListener('alpine:init', () => {
    Alpine.data('cctvFilter', (cctvs = [], kabupatenKotas = [], kecamatans = [], prefix = '', isAdmin = false) => ({
        cctvs,
        kabupatenKotas,
        kecamatans,
        prefix,
        isAdmin,

        filter: {
            kabupaten_kota: '',
            kecamatan: '',
            dapur_id: '',
            status: '',
        },
        search: '',

        page: 1,
        perPage: 10,

        dapurPage: 1,
        dapurPerPage: 10,

        get kabupatenOptions() {
            // Semua kabupaten/kota dari controller (config)
            return this.kabupatenKotas;
        },

        get kecamatanOptions() {
            // Kecamatan yang memiliki dapur di kabupaten yang dipilih
            if (!this.filter.kabupaten_kota) return [];
            const kecs = new Set();
            this.cctvs.forEach((c) => {
                const d = c.dapur || {};
                if (d.kabupaten_kota === this.filter.kabupaten_kota && d.kecamatan) {
                    kecs.add(d.kecamatan);
                }
            });
            return Array.from(kecs).sort();
        },

        get dapurOptions() {
            // Dapur yang cocok dengan kabupaten + kecamatan yang dipilih
            let list = this.cctvs;
            if (this.filter.kabupaten_kota) {
                list = list.filter((c) => {
                    const d = c.dapur || {};
                    return d.kabupaten_kota === this.filter.kabupaten_kota;
                });
            }
            if (this.filter.kecamatan) {
                list = list.filter((c) => {
                    const d = c.dapur || {};
                    return d.kecamatan === this.filter.kecamatan;
                });
            }
            // Uniq by dapur id
            const seen = new Set();
            const uniq = [];
            list.forEach((c) => {
                const d = c.dapur || {};
                if (!seen.has(d.id)) {
                    seen.add(d.id);
                    uniq.push({ id: d.id, nama: d.nama, wilayah: (d.kecamatan ? d.kecamatan + ', ' : '') + (d.kabupaten_kota || '') });
                }
            });
            return uniq;
        },

        get paginatedDapurOptions() {
            const start = (this.dapurPage - 1) * this.dapurPerPage;
            return this.dapurOptions.slice(start, start + this.dapurPerPage);
        },

        get totalDapurPages() {
            return Math.max(1, Math.ceil(this.dapurOptions.length / this.dapurPerPage));
        },

        get filteredCctvs() {
            let list = this.cctvs;
            if (this.filter.kabupaten_kota) {
                list = list.filter((c) => {
                    const d = c.dapur || {};
                    return d.kabupaten_kota === this.filter.kabupaten_kota;
                });
            }
            if (this.filter.kecamatan) {
                list = list.filter((c) => {
                    const d = c.dapur || {};
                    return d.kecamatan === this.filter.kecamatan;
                });
            }
            if (this.filter.dapur_id) {
                list = list.filter((c) => String((c.dapur || {}).id) === String(this.filter.dapur_id));
            }
            if (this.filter.status) {
                list = list.filter((c) => c.status === this.filter.status);
            }
            if (this.search) {
                const q = this.search.toLowerCase();
                list = list.filter((c) => {
                    const d = c.dapur || {};
                    return (
                        String(c.nama || '').toLowerCase().includes(q) ||
                        String(d.nama || '').toLowerCase().includes(q) ||
                        String(c.stream_key || '').toLowerCase().includes(q)
                    );
                });
            }
            return list;
        },

        get paginatedCctvs() {
            const start = (this.page - 1) * this.perPage;
            return this.filteredCctvs.slice(start, start + this.perPage);
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredCctvs.length / this.perPage));
        },

        get rangeText() {
            const total = this.filteredCctvs.length;
            if (total === 0) return '0 kamera';
            const start = (this.page - 1) * this.perPage + 1;
            const end = Math.min(this.page * this.perPage, total);
            return `Menampilkan ${start}–${end} dari ${total} kamera`;
        },

        resetPage() {
            this.page = 1;
            this.dapurPage = 1;
        },

        prevDapurPage() {
            if (this.dapurPage > 1) this.dapurPage--;
        },

        nextDapurPage() {
            if (this.dapurPage < this.totalDapurPages) this.dapurPage++;
        },

        resetFilters() {
            this.filter = { kabupaten_kota: '', kecamatan: '', dapur_id: '', status: '' };
            this.search = '';
            this.page = 1;
            this.dapurPage = 1;
        },
    }));
});
