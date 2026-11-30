// Form user create & edit — data dapur dikirim dari view
document.addEventListener('alpine:init', () => {
    Alpine.data('userForm', (dapurs = [], role = '', dapurIds = [], kepalaDapurId = '', kabupatenKota = '') => ({
        selectedRole: role,
        selectedDapurIds: dapurIds,
        kepalaDapurId,
        selectedKabupatenKota: kabupatenKota,
        dapurIdsByKabupaten: {},
        dapurs,

        init() {
            // Simpan pilihan awal per wilayah supaya pindah wilayah bolak-balik
            // tidak menghapus chip yang sudah dipilih.
            if (this.selectedKabupatenKota) {
                this.dapurIdsByKabupaten[this.selectedKabupatenKota] = [...this.selectedDapurIds];
            }
        },

        get selectedKepalaDapur() {
            const selected = this.dapurs.find((d) => d.id == this.kepalaDapurId);
            return selected?.kepala_dapur_name || '';
        },

        handleRoleChange() {
            this.selectedDapurIds = [];
            this.kepalaDapurId = '';
            this.selectedKabupatenKota = '';
            this.dapurIdsByKabupaten = {};
        },

        handleKabupatenChange(newKabupaten) {
            const oldKabupaten = this.selectedKabupatenKota;
            // Simpan chip wilayah lama (jika ada) sebelum pindah.
            if (oldKabupaten) {
                this.dapurIdsByKabupaten[oldKabupaten] = [...this.selectedDapurIds];
            }
            this.selectedKabupatenKota = newKabupaten;
            // Restore chip wilayah baru jika pernah dipilih sebelumnya.
            this.selectedDapurIds = this.dapurIdsByKabupaten[newKabupaten] ? [...this.dapurIdsByKabupaten[newKabupaten]] : [];
        },

        toggleDapur(id) {
            const idx = this.selectedDapurIds.indexOf(id);
            if (idx === -1) {
                this.selectedDapurIds.push(id);
            } else {
                this.selectedDapurIds.splice(idx, 1);
            }
        },

        removeDapur(id) {
            this.selectedDapurIds = this.selectedDapurIds.filter((d) => d !== id);
        },

        getDapurName(id) {
            const d = this.dapurs.find((d) => d.id == id);
            return d ? d.nama : id;
        },
    }));
});
