// Multi-select dapur (pengawas) — dipakai users/create & users/edit.
// Komponen ini bersarang di dalam scope form (userForm), jadi data induk
// diambil dari scope elemen induknya.
document.addEventListener('alpine:init', () => {
    Alpine.data('dapurMultiSelect', () => ({
        searchQuery: '',

        get parent() {
            return Alpine.$data(this.$el.parentElement);
        },

        get filteredDapurs() {
            const dapurs = this.parent.dapurs || [];
            const kab = this.parent.selectedKabupatenKota;
            let list = kab ? dapurs.filter((d) => d.kabupaten_kota === kab) : dapurs;
            if (!this.searchQuery) return list;
            const q = this.searchQuery.toLowerCase();
            return list.filter(
                (d) => d.nama.toLowerCase().includes(q) || (d.wilayah || '').toLowerCase().includes(q),
            );
        },

        toggleDapur(id) {
            this.parent.toggleDapur(id);
        },

        removeDapur(id) {
            this.parent.removeDapur(id);
        },

        getDapurName(id) {
            return this.parent.getDapurName(id);
        },
    }));
});