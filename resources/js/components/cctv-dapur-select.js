// Pemilihan dapur untuk form CCTV (create & edit) — single selection.
// UI mirip persis dengan dapurMultiSelect('single') di admin/users/create.
// Standalone: data dikirim dari view, tidak bergantung pada scope userForm.
document.addEventListener('alpine:init', () => {
    Alpine.data('cctvDapurSelect', (dapurs = [], kabupatenKota = [], initialId = null) => ({
        dapurs,
        kabupatenKota,
        selectedKabupaten: '',
        selectedKecamatan: '',
        searchQuery: '',
        page: 1,
        perPage: 10,
        selectedDapurId: initialId ? String(initialId) : '',

        init() {
            // Saat diedit dengan dapur yang sudah ada, otomatis pilih kabupaten & kecamatan-nya.
            if (this.selectedDapurId) {
                const current = this.dapurs.find((d) => String(d.id) === this.selectedDapurId);
                if (current) {
                    this.selectedKabupaten = current.kabupaten_kota || '';
                    this.selectedKecamatan = current.kecamatan || '';
                }
            }
        },

        get kabupatenOptions() {
            // Semua kabupaten/kota dari config (tidak hanya yang sudah punya dapur).
            return Array.from(this.kabupatenKota).sort();
        },

        get kecamatanOptions() {
            if (!this.selectedKabupaten) return [];
            const kecs = new Set();
            this.dapurs.forEach((d) => {
                if (d.kabupaten_kota === this.selectedKabupaten && d.kecamatan) {
                    kecs.add(d.kecamatan);
                }
            });
            return Array.from(kecs).sort();
        },

        get filteredDapurs() {
            // Sembunyikan daftar dapur sampai Kabupaten/Kota dipilih.
            if (!this.selectedKabupaten) return [];
            let list = this.dapurs.filter((d) => d.kabupaten_kota === this.selectedKabupaten);
            if (this.selectedKecamatan) {
                list = list.filter((d) => d.kecamatan === this.selectedKecamatan);
            }
            if (this.searchQuery) {
                const q = this.searchQuery.toLowerCase();
                list = list.filter(
                    (d) =>
                        d.nama.toLowerCase().includes(q) ||
                        (d.kecamatan || '').toLowerCase().includes(q) ||
                        (d.kabupaten_kota || '').toLowerCase().includes(q),
                );
            }
            return list;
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

        resetPage() {
            this.page = 1;
        },

        handleKabupatenChange() {
            this.selectedKecamatan = '';
            this.selectedDapurId = '';
            this.page = 1;
        },

        selectDapur(id) {
            this.selectedDapurId = String(id);
        },

        removeDapur() {
            this.selectedDapurId = '';
        },

        isSelected(id) {
            return this.selectedDapurId === String(id);
        },

        getDapurName(id) {
            const d = this.dapurs.find((d) => String(d.id) === id);
            return d ? d.nama : id;
        },

        getDapurWilayah(dapur) {
            const parts = [];
            if (dapur.kecamatan) parts.push(dapur.kecamatan);
            if (dapur.kabupaten_kota) parts.push(dapur.kabupaten_kota);
            return parts.join(', ');
        },
    }));
});
