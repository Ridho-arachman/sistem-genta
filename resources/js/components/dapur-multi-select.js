// Multi-select dapur (pengawas) — dipakai users/create & users/edit.
// Komponen ini bersarang di dalam scope form (userForm), jadi data induk
// diambil dari scope elemen induknya.
document.addEventListener('alpine:init', () => {
    Alpine.data('dapurMultiSelect', () => ({
        searchQuery: '',
        filterKecamatan: '',
        page: 1,
        perPage: 10,

        get parent() {
            return Alpine.$data(this.$el.parentElement);
        },

        get kecamatanOptions() {
            const kab = this.parent.selectedKabupatenKota;
            if (!kab) return [];
            const dapurs = this.parent.dapurs || [];
            const kecamatan = new Set();
            dapurs.forEach((d) => {
                if (d.kabupaten_kota === kab && d.kecamatan) {
                    kecamatan.add(d.kecamatan);
                }
            });
            return Array.from(kecamatan).sort();
        },

        get filteredDapurs() {
            const dapurs = this.parent.dapurs || [];
            const kab = this.parent.selectedKabupatenKota;
            const kec = this.filterKecamatan;
            let list = kab ? dapurs.filter((d) => d.kabupaten_kota === kab) : dapurs;
            if (kec) {
                list = list.filter((d) => d.kecamatan === kec);
            }
            if (!this.searchQuery) return list;
            const q = this.searchQuery.toLowerCase();
            return list.filter(
                (d) =>
                    d.nama.toLowerCase().includes(q) ||
                    (d.wilayah || '').toLowerCase().includes(q) ||
                    (d.kecamatan || '').toLowerCase().includes(q) ||
                    (d.kabupaten_kota || '').toLowerCase().includes(q),
            );
        },

        resetPage() {
            this.page = 1;
        },

        get paginatedDapurs() {
            const start = (this.page - 1) * this.perPage;
            return this.filteredDapurs.slice(start, start + this.perPage);
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredDapurs.length / this.perPage));
        },

        get rangeText() {
            const total = this.filteredDapurs.length;
            if (total === 0) return '0 dapur';
            const start = (this.page - 1) * this.perPage + 1;
            const end = Math.min(this.page * this.perPage, total);
            return `Menampilkan ${start}–${end} dari ${total} dapur`;
        },

        toggleDapur(id) {
            this.parent.toggleDapur(id);
        },

        removeDapur(id) {
            this.parent.removeDapur(id);
        },

        handleKabupatenChange(newKabupaten) {
            // Tetap reset halaman + kecamatan saat pindah kabupaten/kota.
            this.page = 1;
            this.filterKecamatan = '';
            const oldKabupaten = this.parent.selectedKabupatenKota;
            if (oldKabupaten) {
                this.parent.dapurIdsByKabupaten[oldKabupaten] = [...this.parent.selectedDapurIds];
            }
            this.parent.selectedKabupatenKota = newKabupaten || '';
            this.parent.selectedDapurIds = this.parent.dapurIdsByKabupaten[this.parent.selectedKabupatenKota]
                ? [...this.parent.dapurIdsByKabupaten[this.parent.selectedKabupatenKota]]
                : [];
        },

        getDapurName(id) {
            return this.parent.getDapurName(id);
        },
    }));
});
