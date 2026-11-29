// Toggle tampil/sembunyi password di halaman profil (hindari JS inline di Blade).
document.addEventListener('alpine:init', () => {
    Alpine.data('passwordVisibility', () => ({
        show: {},

        toggle(field) {
            this.show[field] = !this.show[field];
        },

        visible(field) {
            return !!this.show[field];
        },
    }));
});
