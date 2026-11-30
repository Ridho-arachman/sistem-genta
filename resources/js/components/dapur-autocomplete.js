// Autocomplete dapur — dipakai di filter CCTV (/admin/cctvs).
// Standalone: data dikirim dari view (id, label, wilayah), tanpa scope parent.
// Pencarian mencocokkan nama dapur atau wilayah (kecamatan/kabupaten).
// Setelah dipilih, form disubmit otomatis agar filter jalan.
document.addEventListener('alpine:init', () => {
    Alpine.data('dapurAutocomplete', (dapurs = [], selectedId = '') => ({
        dapurs,
        selectedId: selectedId ? String(selectedId) : '',
        searchQuery: '',
        showDropdown: false,
        highlightedIndex: -1,

        init() {
            if (this.selectedId) {
                const current = this.dapurs.find((x) => String(x.id) === this.selectedId);
                if (current) this.searchQuery = current.label;
            }
        },

        get filteredDapurs() {
            if (!this.searchQuery) return this.dapurs;
            const q = this.searchQuery.toLowerCase();
            return this.dapurs.filter(
                (d) =>
                    d.label.toLowerCase().includes(q) ||
                    (d.wilayah || '').toLowerCase().includes(q),
            );
        },

        selectDapur(dapur) {
            this.selectedId = String(dapur.id);
            this.searchQuery = dapur.label;
            this.showDropdown = false;
            this.highlightedIndex = -1;

            // Submit form filter agar pilihan dapur diterapkan.
            const form = this.$el.closest('form');
            if (form) form.requestSubmit();
        },

        focusFirstOption() {
            if (this.filteredDapurs.length > 0) this.highlightedIndex = 0;
        },

        focusLastOption() {
            if (this.filteredDapurs.length > 0) this.highlightedIndex = this.filteredDapurs.length - 1;
        },

        selectHighlighted() {
            if (this.highlightedIndex >= 0 && this.highlightedIndex < this.filteredDapurs.length) {
                this.selectDapur(this.filteredDapurs[this.highlightedIndex]);
            }
        },
    }));
});
