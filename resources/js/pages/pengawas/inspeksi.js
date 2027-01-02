// Halaman form inspeksi pengawas: foto mentah + GPS ketat + deteksi mock lokasi (native Android)

document.addEventListener('alpine:init', () => {
    Alpine.data('inspeksiForm', () => ({
        photo: null, // {id, dataUrl, lat, lng, accuracy, capturedAt, mocked, gpsStatus}
        loading: false,
        submitting: false,
        previewOpen: false,
        previewMap: null,
        indikator: [
            'Kebersihan dan sanitasi',
            'Penyimpanan bahan',
            'Proses pengolahan',
            'Distribusi makanan',
            'Peralatan dan fasilitas',
        ],
        errors: { dapur: '', hasil: ['', '', '', '', ''], foto: '', gps: '' },

        get previewGps() {
            if (!this.photo?.lat || !this.photo?.lng) {
                return 'GPS tidak tersedia';
            }
            const accuracy = this.photo.accuracy ? `  (±${Math.round(this.photo.accuracy)}m)` : '';
            let waktu = '';
            if (this.photo.capturedAt) {
                waktu = ' · ' + new Date(this.photo.capturedAt).toLocaleString('id-ID');
            }
            return `📍 ${this.photo.lat}, ${this.photo.lng}${accuracy}${waktu}`;
        },

        get previewHasGps() {
            return !!(this.photo?.lat && this.photo?.lng);
        },

        // Capacitor dulu (aplikasi), fallback ke geolocation browser.
        // Paksa akurasi tinggi tanpa cache (maximumAge: 0).
        async getPosition() {
            if (window.Capacitor?.Plugins?.Geolocation) {
                return window.Capacitor.Plugins.Geolocation.getCurrentPosition({
                    enableHighAccuracy: true,
                    timeout: 20000,
                    maximumAge: 0,
                });
            }
            if (!navigator.geolocation) {
                return Promise.reject(new Error('Geolocation not supported'));
            }
            return new Promise((resolve, reject) => {
                navigator.geolocation.getCurrentPosition(resolve, reject, {
                    enableHighAccuracy: true,
                    timeout: 20000,
                    maximumAge: 0,
                });
            });
        },

        // Deteksi mock lokasi via plugin Capacitor kustom LocationGuard (native Android).
        // Di web / browser plugin tidak tersedia → fallback mocked = false.
        async detectMockLocation() {
            try {
                const status = await window.Capacitor?.Plugins?.LocationGuard?.getStatus?.({});
                if (status && status.mocked === true) {
                    return true;
                }
            } catch (err) {
                console.warn('LocationGuard.getStatus tidak tersedia:', err);
            }
            return false;
        },

        // Klik kartu foto: cek GPS dulu, lalu buka kamera / preview
        async openCamera() {
            this.errors.foto = '';
            this.errors.gps = '';

            try {
                await this.getPosition();
            } catch (err) {
                let msg = 'GPS tidak aktif. ';
                if (err.code === 1) msg += 'Izin lokasi ditolak. ';
                else if (err.code === 2) msg += 'Lokasi tidak tersedia. ';
                else if (err.code === 3) msg += 'Timeout. ';
                this.errors.gps = msg + 'Aktifkan GPS sebelum ambil foto.';
                return;
            }

            if (this.photo?.dataUrl) {
                this.openPreview();
            } else {
                this.$refs.photoInput.click();
            }
        },

        async handlePhotoSelected(event) {
            const input = event.target;
            const file = input.files?.[0];
            if (!file) {
                return;
            }
            if (!file.type.startsWith('image/')) {
                this.errors.foto = 'Bukan file gambar';
                input.value = '';
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                this.errors.foto = 'Foto terlalu besar (maks 5MB)';
                input.value = '';
                return;
            }

            this.errors.foto = '';
            this.loading = true;

            try {
                const dataUrl = await new Promise((resolve) => {
                    const reader = new FileReader();
                    reader.onload = (e) => resolve(e.target.result);
                    reader.readAsDataURL(file);
                });

                const photoId = 'photo_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                this.photo = {
                    id: photoId,
                    dataUrl,
                    lat: '',
                    lng: '',
                    accuracy: '',
                    capturedAt: '',
                    mocked: false,
                    gpsStatus: 'loading',
                };
                input.value = '';

                // Deteksi lokasi palsu + ambil GPS (background)
                this.attachLocation(photoId, dataUrl);
            } catch (err) {
                console.error('Photo processing error:', err);
                this.errors.foto = 'Gagal memproses foto';
            } finally {
                this.loading = false;
            }
        },

        async attachLocation(photoId, originalDataUrl) {
            if (!this.photo || this.photo.id !== photoId) {
                return;
            }

            try {
                // Deteksi mock lokasi (native Android) sebelum mengambil GPS
                const mocked = await this.detectMockLocation();
                this.photo.mocked = mocked;

                const position = await this.getPosition();
                const accuracy = position.coords.accuracy;
                const lat = position.coords.latitude.toFixed(6);
                const lng = position.coords.longitude.toFixed(6);
                const capturedAt = new Date(position.timestamp || Date.now()).toISOString();

                // Foto dikirim MENTAH tanpa watermark canvas
                this.photo.dataUrl = originalDataUrl;
                this.photo.lat = lat;
                this.photo.lng = lng;
                this.photo.accuracy = accuracy;
                this.photo.capturedAt = capturedAt;
                this.photo.gpsStatus = 'success';
            } catch (err) {
                let msg = 'GPS tidak tersedia';
                if (err.code === 1 || err.message?.includes('denied')) {
                    msg += ' (izin lokasi ditolak)';
                } else if (err.code === 2 || err.message?.includes('unavailable')) {
                    msg += ' (lokasi tidak tersedia)';
                } else if (err.code === 3 || err.message?.includes('timeout')) {
                    msg += ' (timeout)';
                }
                console.warn('GPS error:', msg, err);

                // Tanpa GPS tetap simpan foto asli (tanpa gabungan)
                this.photo.dataUrl = originalDataUrl;
                this.photo.lat = '';
                this.photo.lng = '';
                this.photo.accuracy = '';
                this.photo.capturedAt = '';
                this.photo.gpsStatus = 'error';
            }
        },

        removePhoto() {
            this.photo = null;
            this.$refs.photoInput.value = '';
        },

        openPreview() {
            if (!this.photo?.dataUrl) {
                return;
            }
            this.previewOpen = true;
            document.body.style.overflow = 'hidden';
            if (this.previewHasGps) {
                this.$nextTick(() => this.initPreviewMap());
            }
        },

        closePreview() {
            this.previewOpen = false;
            document.body.style.overflow = '';
            if (this.previewMap) {
                this.previewMap.remove();
                this.previewMap = null;
            }
        },

        // Inisialisasi peta Leaflet saat modal dibuka (lazy).
        // Dipanggil ulang setiap kali modal dibuka kembali karena peta
        // di-destroy saat ditutup (lihat closePreview()).
        initPreviewMap() {
            const el = document.getElementById('previewMap');
            if (!el || !this.photo?.lat || !this.photo?.lng) {
                return;
            }

            // Destroy instance lama jika ada (antisipasi re-init).
            if (this.previewMap) {
                this.previewMap.remove();
            }

            this.previewMap = L.map('previewMap', {
                zoomControl: true,
                scrollWheelZoom: false,
                dragging: true,
                touchZoom: true,
                doubleClickZoom: true,
                keyboard: true,
                tap: true,
                boxZoom: false,
            }).setView([this.photo.lat, this.photo.lng], 14);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution:
                    '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(this.previewMap);

            // Marker pin custom mengikuti pola divIcon di resources/css/vendor.css (.custom-marker).
            const icon = L.divIcon({
                className: 'custom-marker',
                html:
                    '<div style="width: 28px; height: 28px; background: #E50000; border: 3px solid white; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); box-shadow: 0 2px 8px rgba(0,0,0,0.3);"><div style="width: 12px; height: 12px; background: white; border-radius: 50%; margin: 5px auto 0; transform: rotate(45deg);"></div></div>',
                iconSize: [28, 28],
                iconAnchor: [14, 28],
                popupAnchor: [0, -28],
            });

            L.marker([this.photo.lat, this.photo.lng], { icon }).addTo(this.previewMap);

            // Circle akurasi opsional berdasarkan akurasi GPS foto.
            if (this.photo.accuracy) {
                L.circle([this.photo.lat, this.photo.lng], {
                    radius: parseFloat(this.photo.accuracy),
                    color: '#E50000',
                    fillColor: '#E50000',
                    fillOpacity: 0.15,
                    weight: 1,
                }).addTo(this.previewMap);
            }

            this.previewMap.invalidateSize();
        },

        submit() {
            const form = this.$refs.form;
            const dapur = form.querySelector('select[name="dapur_id"]');

            this.errors = { dapur: '', hasil: ['', '', '', '', ''], foto: '', gps: '', catatan: '' };

            if (!dapur.value) {
                this.errors.dapur = 'Pilih dapur dulu';
                dapur.focus();
                return;
            }

            const validHasil = ['sesuai_standar', 'perlu_perbaikan', 'temuan_kritis'];
            const hasilSelects = [...form.querySelectorAll('select[name="hasil[]"]')];
            let hasilError = false;
            for (let i = 0; i < 5; i++) {
                const val = hasilSelects[i]?.value;
                if (!val) {
                    this.errors.hasil[i] = 'Pilih hasil: ' + this.indikator[i];
                    hasilSelects[i]?.focus();
                    hasilError = true;
                } else if (!validHasil.includes(val)) {
                    this.errors.hasil[i] = 'Nilai hasil tidak valid: ' + val;
                    hasilSelects[i]?.focus();
                    hasilError = true;
                }
            }
            if (hasilError) {
                return;
            }

            if (!this.photo?.dataUrl) {
                this.errors.foto = 'Foto dapur belum diisi. Klik area foto untuk mengambil gambar.';
                return;
            }

            // Validasi format dan ukuran foto (maksimal 5 MB)
            const mimeMatch = this.photo.dataUrl.match(/^data:image\/(jpg|jpeg|png|webp);base64,/);
            if (!mimeMatch) {
                this.errors.foto = 'Format foto tidak valid. Gunakan JPG, PNG, atau WebP.';
                return;
            }
            const base64 = this.photo.dataUrl.split(',')[1];
            const fotoBytes = Math.ceil((base64.length * 3) / 4);
            const maxFotoBytes = 5 * 1024 * 1024; // 5 MB
            if (fotoBytes > maxFotoBytes) {
                this.errors.foto = 'Foto maksimal 5 MB.';
                return;
            }

            if (this.photo.gpsStatus === 'loading') {
                this.errors.gps = 'Tunggu foto selesai diproses (GPS masih loading).';
                return;
            }

            // Blokir jika lokasi palsu (mock location) terdeteksi
            if (this.photo.mocked === true) {
                this.errors.gps = 'Lokasi palsu (mock location) terdeteksi. Matikan aplikasi pengubah GPS lalu coba lagi.';
                return;
            }

            if (!this.photo.lat || !this.photo.lng) {
                this.errors.gps =
                    'GPS gagal didapatkan. Lokasi wajib terisi sebelum kirim laporan. Coba ambil foto ulang.';
                return;
            }

            if (this.photo.lat < -90 || this.photo.lat > 90 || this.photo.lng < -180 || this.photo.lng > 180) {
                this.errors.gps = 'Koordinat GPS di luar rentang yang valid.';
                return;
            }

            // Validasi akurasi GPS (maksimal 100 meter)
            const accuracy = parseFloat(this.photo.accuracy || '0');
            if (!this.photo.accuracy || accuracy > 100) {
                this.errors.gps =
                    'Akurasi GPS terlalu rendah (±' + Math.round(accuracy) + ' m, maksimal 100 m). Pindah ke area terbuka lalu coba lagi.';
                return;
            }

            // Validasi catatan (maksimal 2000 karakter)
            const catatan = form.querySelector('textarea[name="catatan"]');
            if (catatan && catatan.value.length > 2000) {
                this.errors.catatan = 'Catatan terlalu panjang (maksimal 2000 karakter).';
                catatan.focus();
                return;
            }

            const dapurText = dapur.options[dapur.selectedIndex].text;
            const confirmed = window.confirm(
                'Kirim laporan sekarang?\n\nData yang akan dikirim:\n- Dapur: ' +
                    dapurText +
                    '\n- Foto: tersedia\n- GPS: ' +
                    this.photo.lat +
                    ', ' +
                    this.photo.lng,
            );
            if (!confirmed) {
                return;
            }

            // Isi hidden input sebelum form.submit()
            const inputAccuracy = form.querySelector('input[name="gps_accuracy"]');
            const inputCapturedAt = form.querySelector('input[name="gps_captured_at"]');
            const inputMock = form.querySelector('input[name="is_mock_location"]');
            if (inputAccuracy) inputAccuracy.value = String(this.photo.accuracy || '');
            if (inputCapturedAt) inputCapturedAt.value = this.photo.capturedAt || '';
            if (inputMock) inputMock.value = this.photo.mocked === true ? '1' : '0';

            this.submitting = true;
            form.submit();
        },
    }));
});
