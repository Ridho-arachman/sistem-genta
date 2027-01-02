// Halaman form inspeksi pengawas: foto mentah + GPS ketat + deteksi mock lokasi (native Android)
import html2canvas from 'html2canvas';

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

        // Generate watermark SYNC dari data URL (tanpa tunggu GPS)
        generateWatermarkSync(dataUrl) {
            return new Promise((resolve) => {
                const img = new Image();
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');
                    
                    canvas.width = img.width;
                    canvas.height = img.height;
                    ctx.drawImage(img, 0, 0);
                    
                    // Panel gelap semi-transparan di bawah
                    const margin = Math.max(6, Math.round(img.width * 0.012));
                    const padding = Math.max(10, Math.round(img.width * 0.015));
                    const panelHeight = Math.round(img.height * 0.28);
                    const panelY = img.height - margin - panelHeight;
                    const panelX = margin;
                    const panelWidth = img.width - 2 * margin;
                    
                    ctx.fillStyle = 'rgba(8, 12, 20, 0.65)';
                    this.roundRect(ctx, panelX, panelY, panelWidth, panelHeight, Math.max(10, Math.round(img.width * 0.016)));
                    ctx.fill();
                    
                    // Bagi panel 50:50
                    const contentWidth = panelWidth - 2 * padding;
                    const mapColumnWidth = Math.floor(contentWidth / 2);
                    const mapSize = Math.min(mapColumnWidth, panelHeight - 2 * padding);
                    const mapX = panelX + padding;
                    const mapY = panelY + padding + Math.floor((panelHeight - 2 * padding - mapSize) / 2);
                    
                    // Background peta (abu-abu terang)
                    ctx.fillStyle = '#F5F5F5';
                    ctx.fillRect(mapX, mapY, mapSize, mapSize);
                    
                    // Border peta
                    ctx.strokeStyle = '#FFFFFF';
                    ctx.lineWidth = 3;
                    ctx.strokeRect(mapX, mapY, mapSize, mapSize);
                    
                    // Pin lokasi
                    const pinRadius = Math.max(10, Math.round(mapSize * 0.08));
                    const pinX = mapX + mapSize / 2;
                    const pinY = mapY + mapSize / 2;
                    ctx.fillStyle = 'rgba(0, 0, 0, 0.3)';
                    ctx.beginPath();
                    ctx.ellipse(pinX, pinY + pinRadius * 0.8, pinRadius, pinRadius * 0.4, 0, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.fillStyle = '#FFFFFF';
                    ctx.beginPath();
                    ctx.arc(pinX, pinY - pinRadius * 1.5, pinRadius * 1.2, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.beginPath();
                    ctx.moveTo(pinX, pinY);
                    ctx.lineTo(pinX - pinRadius, pinY - pinRadius * 0.7);
                    ctx.lineTo(pinX + pinRadius, pinY - pinRadius * 0.7);
                    ctx.closePath();
                    ctx.fill();
                    ctx.fillStyle = '#DC2626';
                    ctx.beginPath();
                    ctx.arc(pinX, pinY - pinRadius * 1.5, pinRadius, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.fillStyle = '#FFFFFF';
                    ctx.beginPath();
                    ctx.arc(pinX, pinY - pinRadius * 1.5, pinRadius * 0.4, 0, Math.PI * 2);
                    ctx.fill();
                    
                    // Teks watermark
                    const textX = mapX + mapSize + Math.max(14, Math.round(padding * 0.8));
                    const textY = panelY + padding;
                    const bodySize = Math.max(14, Math.round(img.width * 0.022));
                    const lineHeight = Math.round(bodySize * 1.35);
                    
                    ctx.textBaseline = 'top';
                    const headerSize = Math.max(14, Math.round(bodySize * 1.35));
                    const subHeaderSize = Math.max(12, Math.round(bodySize * 1.1));
                    ctx.font = `bold ${headerSize}px Inter, system-ui, sans-serif`;
                    ctx.fillStyle = '#E6C66A';
                    ctx.fillText('LAPORAN PENGAWASAN', textX, textY);
                    ctx.font = `bold ${subHeaderSize}px Inter, system-ui, sans-serif`;
                    ctx.fillStyle = '#FCD34D';
                    ctx.fillText('Terverifikasi Server', textX, textY + headerSize + 4);
                    
                    let currentY = textY + headerSize + subHeaderSize + 14;
                    ctx.font = `${bodySize}px Inter, system-ui, sans-serif`;
                    ctx.fillStyle = '#F1F5F9';
                    
                    // Tampilkan data GPS jika sudah ada, atau placeholder jika belum
                    if (this.photo?.lat && this.photo?.lng) {
                        ctx.fillText(`${this.photo.lat.toFixed(6)}, ${this.photo.lng.toFixed(6)}`, textX, currentY);
                        currentY += lineHeight;
                        
                        // Tanggal & waktu
                        const now = this.photo.capturedAt ? new Date(this.photo.capturedAt) : new Date();
                        const dateStr = now.toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
                        const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
                        ctx.fillText(dateStr, textX, currentY);
                        currentY += lineHeight;
                        ctx.fillText(timeStr, textX, currentY);
                        currentY += lineHeight * 1.2;
                        
                        // Akurasi GPS
                        if (this.photo.accuracy) {
                            ctx.fillText(`Akurasi: ±${Math.round(this.photo.accuracy)} meter`, textX, currentY);
                        }
                    } else {
                        ctx.fillText('Memproses lokasi...', textX, currentY);
                    }
                    
                    canvas.toBlob((blob) => {
                        const reader = new FileReader();
                        reader.onload = () => resolve(reader.result);
                        reader.readAsDataURL(blob);
                    }, 'image/jpeg', 0.88);
                };
                img.src = dataUrl;
            });
        },

        // Helper: Render peta Leaflet ke Canvas (untuk di-burn ke foto)
        async renderLeafletMapToCanvas(mapX, mapY, mapSize, lat, lng, zoom, ctx, canvas, resolve, img, panelY, panelHeight, padding, textX, bodySize, lineHeight) {
            // Buat containerLeaflet sementara (hidden)
            const container = document.createElement('div');
            container.style.position = 'absolute';
            container.style.left = '-9999px';
            container.style.width = mapSize + 'px';
            container.style.height = mapSize + 'px';
            document.body.appendChild(container);
            
            // Inisialisasi peta Leaflet
            const map = L.map(container, {
                center: [lat, lng],
                zoom: zoom,
                zoomControl: false,
                attributionControl: false,
                dragging: false,
                touchZoom: false,
                scrollWheelZoom: false,
                doubleClickZoom: false,
                keyboard: false,
                tap: false,
            });
            
            // Tambahkan tile layer (OpenStreetMap)
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
            }).addTo(map);
            
            // Tambahkan marker
            L.marker([lat, lng]).addTo(map);
            
            // Tunggu peta selesai render
            map.whenReady(() => {
                setTimeout(() => {
                    // Use html2canvas to render Leaflet map to canvas
                    html2canvas(container, {
                        useCORS: true,
                        allowTaint: true,
                        backgroundColor: '#F5F5F5',
                        width: mapSize,
                        height: mapSize,
                    }).then((mapCanvas) => {
                        // Gambar peta Leaflet ke canvas utama
                        ctx.drawImage(mapCanvas, mapX, mapY, mapSize, mapSize);
                        
                        // Gambar pin di tengah
                        this.drawGeotagPin(ctx, mapX + mapSize / 2, mapY + mapSize / 2, mapSize);
                        
                        // Gambar teks watermark
                        this.drawWatermarkText(ctx, panelY, panelHeight, padding, textX, bodySize, lineHeight, img, resolve, canvas);
                        
                        // Cleanup
                        map.remove();
                        document.body.removeChild(container);
                    }).catch((err) => {
                        console.error('Error rendering Leaflet map:', err);
                        
                        // Fallback: gambar placeholder
                        ctx.fillStyle = '#F5F5F5';
                        ctx.fillRect(mapX, mapY, mapSize, mapSize);
                        ctx.strokeStyle = '#FFFFFF';
                        ctx.lineWidth = 3;
                        ctx.strokeRect(mapX, mapY, mapSize, mapSize);
                        
                        this.drawGeotagPin(ctx, mapX + mapSize / 2, mapY + mapSize / 2, mapSize);
                        this.drawWatermarkText(ctx, panelY, panelHeight, padding, textX, bodySize, lineHeight, img, resolve, canvas);
                        
                        // Cleanup
                        map.remove();
                        document.body.removeChild(container);
                    });
                }, 500); // Tunggu 500ms agar tile selesai load
            });
        },

        // Helper: Gambar pin lokasi geotag (pin merah dengan lingkaran putih)
        drawGeotagPin(ctx, x, y, mapSize) {
            const pinSize = mapSize * 0.05; // 5% dari map size (lebih kecil, standar geotag)

            // Pin shadow (ellipse di bawah - dulu agar di belakang pin)
            ctx.fillStyle = 'rgba(0, 0, 0, 0.3)';
            ctx.beginPath();
            ctx.ellipse(x, y + pinSize * 1.2, pinSize * 0.7, pinSize * 0.25, 0, 0, Math.PI * 2);
            ctx.fill();

            // Pin body (merah terang)
            ctx.fillStyle = '#EF4444';
            ctx.beginPath();
            ctx.arc(x, y, pinSize, 0, Math.PI * 2);
            ctx.fill();

            // Pin center (putih)
            ctx.fillStyle = '#FFFFFF';
            ctx.beginPath();
            ctx.arc(x, y, pinSize * 0.4, 0, Math.PI * 2);
            ctx.fill();

            // Outer circle (area sekitar pin - transparan, terakhir agar di atas)
            ctx.strokeStyle = 'rgba(239, 68, 68, 0.4)';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.arc(x, y, pinSize * 1.8, 0, Math.PI * 2);
            ctx.stroke();
        },

        // Helper: Gambar teks watermark (koordinat, tanggal, akurasi)
        drawWatermarkText(ctx, panelY, panelHeight, padding, textX, bodySize, lineHeight, img, resolve, canvas) {
            // Teks watermark
            let currentY = panelY + padding;
            ctx.textBaseline = 'top';
            const headerSize = Math.max(12, Math.round(bodySize * 0.8));
            
            // Header
            ctx.font = `bold ${headerSize}px Inter, system-ui, sans-serif`;
            ctx.fillStyle = '#E6C66A';
            ctx.fillText('LAPORAN PENGAWASAN', textX, currentY);
            ctx.font = `${Math.round(headerSize * 0.7)}px Inter, system-ui, sans-serif`;
            ctx.fillStyle = '#CBD5E1';
            ctx.fillText('Terverifikasi Server', textX, currentY + headerSize + 3);
            
            currentY += headerSize * 2 + 12;
            
            // Koordinat GPS
            ctx.font = `bold ${bodySize}px Inter, system-ui, sans-serif`;
            ctx.fillStyle = '#F1F5F9';
            ctx.fillText(`${this.photo.lat.toFixed(6)}, ${this.photo.lng.toFixed(6)}`, textX, currentY);
            currentY += lineHeight;
            
            // Alamat (jika ada)
            if (this.photo.address) {
                ctx.font = `${bodySize}px Inter, system-ui, sans-serif`;
                ctx.fillStyle = '#E2E8F0';
                const maxWidth = panelY + panelHeight - padding - (panelY + padding) - textX;
                const words = this.photo.address.split(' ');
                let line = '';
                for (let i = 0; i < words.length; i++) {
                    const testLine = line + words[i] + ' ';
                    const metrics = ctx.measureText(testLine);
                    if (metrics.width > maxWidth && i > 0) {
                        ctx.fillText(line, textX, currentY);
                        line = words[i] + ' ';
                        currentY += lineHeight;
                    } else {
                        line = testLine;
                    }
                }
                ctx.fillText(line, textX, currentY);
                currentY += lineHeight * 1.2;
            }
            
            // Tanggal & Waktu
            const now = this.photo.capturedAt ? new Date(this.photo.capturedAt) : new Date();
            const dateStr = now.toLocaleDateString('id-ID', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
            const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
            
            ctx.font = `${bodySize}px Inter, system-ui, sans-serif`;
            ctx.fillStyle = '#E2E8F0';
            ctx.fillText(dateStr, textX, currentY);
            currentY += lineHeight;
            ctx.fillText(timeStr, textX, currentY);
            currentY += lineHeight * 1.2;
            
            // Akurasi GPS
            if (this.photo.accuracy) {
                ctx.font = `${bodySize}px Inter, system-ui, sans-serif`;
                ctx.fillStyle = '#CBD5E1';
                ctx.fillText(`Akurasi: ±${Math.round(this.photo.accuracy)} meter`, textX, currentY);
            }
            
            // Render ke data URL
            canvas.toBlob((blob) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result);
                reader.readAsDataURL(blob);
            }, 'image/jpeg', 0.88);
        },

        // Watermark burned-in GPS ke foto (client-side canvas)
        async generateWatermarkedPhoto() {
            if (!this.photo?.dataUrl || !this.photo?.lat || !this.photo?.lng) {
                return this.photo?.dataUrl || null;
            }

            return new Promise((resolve) => {
                const img = new Image();
                img.crossOrigin = 'anonymous';
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');
                    
                    // Set canvas size sama dengan gambar asli
                    canvas.width = img.width;
                    canvas.height = img.height;
                    
                    // Gambar foto asli
                    ctx.drawImage(img, 0, 0);
                    
                    // Panel dengan margin kecil
                    const margin = Math.max(6, Math.round(img.width * 0.012));
                    const padding = Math.max(10, Math.round(img.width * 0.015));
                    
                    // Panel gelap semi-transparan di bawah
                    const panelHeight = Math.round(img.height * 0.28);
                    const panelY = img.height - margin - panelHeight;
                    const panelX = margin;
                    const panelWidth = img.width - 2 * margin;
                    
                    // Gambar panel dengan rounded corners - LEBIH TRANSPARAN
                    ctx.fillStyle = 'rgba(8, 12, 20, 0.65)';
                    this.roundRect(ctx, panelX, panelY, panelWidth, panelHeight, Math.max(10, Math.round(img.width * 0.016)));
                    ctx.fill();
                    
                    // BAGI PANEL JADI 2: KIRI (MAP) & KANAN (TEKS) - 50:50
                    const contentWidth = panelWidth - 2 * padding;
                    const mapColumnWidth = Math.floor(contentWidth / 2);
                    const textColumnWidth = contentWidth - mapColumnWidth;
                    
                    // Map size = tinggi panel - 2*padding (sesuai tinggi kolom)
                    const mapSize = Math.min(
                        mapColumnWidth,
                        panelHeight - 2 * padding
                    );
                    
                    // Posisi peta (kiri, di tengah kolom kiri)
                    const mapX = panelX + padding;
                    const mapY = panelY + padding + Math.floor((panelHeight - 2 * padding - mapSize) / 2);
                    
                    // BACKGROUND PETA (abu-abu terang agar tidak nyatu dengan panel gelap)
                    ctx.fillStyle = '#F5F5F5'; // Abu-abu terang
                    ctx.fillRect(mapX, mapY, mapSize, mapSize);
                    
                    // BORDER PETA (garis putih tebal agar jelas terpisah)
                    ctx.strokeStyle = '#FFFFFF';
                    ctx.lineWidth = 3;
                    ctx.strokeRect(mapX, mapY, mapSize, mapSize);
                    
                    // FETCH PETA REAL DARI OPENSTREETMAP (9 tile 3x3, zoom 18 — sangat dekat, detail bangunan jelas)
                    const lat = parseFloat(this.photo.lat);
                    const lng = parseFloat(this.photo.lng);
                    const zoom = 18;
                    
                    const tileX = Math.floor((lng + 180) / 360 * Math.pow(2, zoom));
                    const tileY = Math.floor((1 - Math.log(Math.tan(lat * Math.PI / 180) + 1 / Math.cos(lat * Math.PI / 180)) / Math.PI) / 2 * Math.pow(2, zoom));
                    const worldX = (lng + 180) / 360 * Math.pow(2, zoom);
                    const worldY = (1 - Math.log(Math.tan(lat * Math.PI / 180) + 1 / Math.cos(lat * Math.PI / 180)) / Math.PI) / 2 * Math.pow(2, zoom);
                    
                    const tileSize = mapSize / 3;
                    
                    // Pecahan posisi GPS di dalam tile (0..1)
                    const fx = worldX - tileX;
                    const fy = worldY - tileY;
                    
                    // Grid tile 4x4 dengan basis yang dipilih agar titik GPS selalu
                    // tepat di TENGAH kotak peta, tanpa celah di tepi mana pun
                    const mX = fx <= 0.5 ? -2 : -1;
                    const mY = fy <= 0.5 ? -2 : -1;
                    
                    const tiles = [];
                    for (let dy = 0; dy < 4; dy++) {
                        for (let dx = 0; dx < 4; dx++) {
                            tiles.push({ x: tileX + mX + dx, y: tileY + mY + dy });
                        }
                    }
                    
                    let loadedTiles = 0;
                    let finished = false;
                    
                    // Selesaikan watermark SETELAH semua tile diproses (atau fallback timeout)
                    const finishWatermark = () => {
                        if (finished) return;
                        finished = true;
                        
                        // Gambar ulang border peta di atas tile (agar tetap terlihat jelas)
                        ctx.strokeStyle = '#FFFFFF';
                        ctx.lineWidth = 3;
                        ctx.strokeRect(mapX, mapY, mapSize, mapSize);
                        
                        // Pin lokasi TEPAT DI TENGAH peta (titik GPS di tengah kotak)
                        const pinRadius = Math.max(10, Math.round(mapSize * 0.09));
                        const pinX = mapX + mapSize / 2;
                        const pinY = mapY + mapSize / 2; // UJUNG LANJIP pin tepat di titik lokasi
                        
                        // Pin teardrop LANCIP (ujung bawah tepat di titik lokasi)
                        // Bola atas + segitiga lancip ke bawah, digabung jadi satu path
                        const ballY = pinY - pinRadius * 1.6;
                        ctx.beginPath();
                        ctx.moveTo(pinX, pinY); // ujung lancip (titik lokasi)
                        ctx.lineTo(pinX - pinRadius * 0.62, ballY + pinRadius * 0.55);
                        ctx.arc(pinX, ballY, pinRadius * 0.85, Math.PI * 0.72, Math.PI * 0.28, false);
                        ctx.lineTo(pinX, pinY);
                        ctx.closePath();
                        
                        // Outline putih (versi sedikit lebih besar) agar kontras di atas peta
                        ctx.fillStyle = '#FFFFFF';
                        ctx.beginPath();
                        ctx.moveTo(pinX, pinY);
                        ctx.lineTo(pinX - pinRadius * 0.75, ballY + pinRadius * 0.6);
                        ctx.arc(pinX, ballY, pinRadius * 0.98, Math.PI * 0.68, Math.PI * 0.32, false);
                        ctx.lineTo(pinX, pinY);
                        ctx.closePath();
                        ctx.fill();
                        
                        // Body pin merah
                        ctx.beginPath();
                        ctx.moveTo(pinX, pinY);
                        ctx.lineTo(pinX - pinRadius * 0.62, ballY + pinRadius * 0.55);
                        ctx.arc(pinX, ballY, pinRadius * 0.85, Math.PI * 0.72, Math.PI * 0.28, false);
                        ctx.lineTo(pinX, pinY);
                        ctx.closePath();
                        ctx.fillStyle = '#DC2626';
                        ctx.fill();
                        
                        // Titik putih di bola pin
                        ctx.fillStyle = '#FFFFFF';
                        ctx.beginPath();
                        ctx.arc(pinX, ballY, pinRadius * 0.34, 0, Math.PI * 2);
                        ctx.fill();
                    
                    // Teks watermark (kanan) - jarak kecil dari tepi peta
                    const textX = mapX + mapSize + Math.max(14, Math.round(padding * 0.8));
                    const textY = panelY + padding;
                    
                    // Body size - LEBIH BESAR agar jelas terbaca,
                    // tapi dibatasi agar tidak meluber keluar panel (judul lebih besar
                    // sehingga total tinggi teks ~9 satuan bodySize)
                    const bodySize = Math.min(
                        Math.max(15, Math.round(img.width * 0.023)),
                        Math.floor((panelHeight - 2 * padding) / 9)
                    );
                    const lineHeight = Math.round(bodySize * 1.25);
                    
                    ctx.fillStyle = '#F1F5F9';
                    ctx.textBaseline = 'top';
                    
                    // Header - judul & sub judul LEBIH BESAR dari teks keterangan lainnya
                    let headerSize = Math.max(14, Math.round(bodySize * 1.35));
                    let subHeaderSize = Math.max(12, Math.round(bodySize * 1.1));
                    
                    // Safety: kecilkan judul jika tidak muat di lebar kolom teks
                    const headerMaxWidth = panelX + panelWidth - padding - textX;
                    ctx.font = `bold ${headerSize}px Inter, system-ui, sans-serif`;
                    const headerTextWidth = ctx.measureText('LAPORAN PENGAWASAN').width;
                    if (headerTextWidth > headerMaxWidth) {
                        headerSize = Math.max(12, Math.floor(headerSize * (headerMaxWidth / headerTextWidth)));
                    }
                    ctx.font = `bold ${subHeaderSize}px Inter, system-ui, sans-serif`;
                    const subHeaderMaxWidth = panelX + panelWidth - padding - textX;
                    const subHeaderTextWidth = ctx.measureText('Terverifikasi Server').width;
                    if (subHeaderTextWidth > subHeaderMaxWidth) {
                        subHeaderSize = Math.max(11, Math.floor(subHeaderSize * (subHeaderMaxWidth / subHeaderTextWidth)));
                    }
                    ctx.font = `bold ${headerSize}px Inter, system-ui, sans-serif`;
                    ctx.fillStyle = '#E6C66A';
                    ctx.fillText('LAPORAN PENGAWASAN', textX, textY);
                    ctx.font = `bold ${subHeaderSize}px Inter, system-ui, sans-serif`;
                    ctx.fillStyle = '#FCD34D';
                    ctx.fillText('Terverifikasi Server', textX, textY + headerSize + 4);
                    
                    // Spacer
                    let currentY = textY + headerSize + subHeaderSize + 14;
                    
                    // Koordinat
                    ctx.font = `bold ${bodySize}px Inter, system-ui, sans-serif`;
                    ctx.fillStyle = '#FFFFFF';
                    const coordsText = `${parseFloat(this.photo.lat).toFixed(6)}, ${parseFloat(this.photo.lng).toFixed(6)}`;
                    ctx.fillText(coordsText, textX, currentY);
                    currentY += lineHeight;
                    
                    // Alamat (jika ada) - wrap maks 3 baris, potong dengan elipsis
                    // agar tidak meluber ke kanan maupun ke bawah panel
                    if (this.photo.address) {
                        ctx.font = `${bodySize}px Inter, system-ui, sans-serif`;
                        ctx.fillStyle = '#F1F5F9';
                        const maxWidth = panelX + panelWidth - padding - textX;
                        const maxAddressLines = 3;
                        const words = String(this.photo.address).trim().split(/\s+/);
                        const lines = [];
                        let line = '';
                        let hasMore = false;
                        for (const word of words) {
                            const testLine = line ? `${line} ${word}` : word;
                            if (ctx.measureText(testLine).width <= maxWidth) {
                                line = testLine;
                                continue;
                            }
                            if (line) {
                                lines.push(line);
                                if (lines.length >= maxAddressLines) {
                                    hasMore = true;
                                    break;
                                }
                            }
                            line = word;
                        }
                        if (line && lines.length < maxAddressLines) {
                            lines.push(line);
                        }
                        // Gambar baris alamat; baris yang masih kepanjangan dipotong dengan elipsis
                        lines.slice(0, maxAddressLines).forEach((l, idx) => {
                            let text = l;
                            const isLast = idx === lines.slice(0, maxAddressLines).length - 1;
                            if (ctx.measureText(text).width > maxWidth || (isLast && hasMore)) {
                                while (text.length > 1 && ctx.measureText(`${text}…`).width > maxWidth) {
                                    text = text.slice(0, -1);
                                }
                                text = `${text}…`;
                            }
                            ctx.fillText(text, textX, currentY);
                            currentY += lineHeight;
                        });
                    }
                    
                    // Batas bawah panel — teks tidak boleh digambar melewatinya
                    const panelBottom = panelY + panelHeight - Math.round(padding * 0.5);
                    
                    // Tanggal & waktu
                    ctx.font = `${bodySize}px Inter, system-ui, sans-serif`;
                    ctx.fillStyle = '#F1F5F9';
                    const waktu = this.photo.capturedAt ? new Date(this.photo.capturedAt) : new Date();
                    const hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][waktu.getDay()];
                    const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][waktu.getMonth()];
                    const tanggalText = `${hari}, ${String(waktu.getDate()).padStart(2, '0')} ${bulan} ${waktu.getFullYear()}`;
                    const jamText = `${String(waktu.getHours()).padStart(2, '0')}:${String(waktu.getMinutes()).padStart(2, '0')} WIB`;
                    if (currentY + lineHeight <= panelBottom) {
                        ctx.fillText(tanggalText, textX, currentY);
                        currentY += Math.round(lineHeight * 0.85);
                    }
                    if (currentY + lineHeight <= panelBottom) {
                        ctx.fillText(jamText, textX, currentY);
                        currentY += lineHeight;
                    }
                    
                    // Akurasi GPS
                    ctx.font = `${Math.round(bodySize * 0.85)}px Inter, system-ui, sans-serif`;
                    ctx.fillStyle = '#E2E8F0';
                    const accuracy = this.photo.accuracy ? Math.round(this.photo.accuracy) : 0;
                    if (currentY + Math.round(lineHeight * 0.85) <= panelBottom) {
                        ctx.fillText(`Akurasi: ±${accuracy} m`, textX, currentY);
                    }
                    
                        // Konversi ke data URL
                        canvas.toBlob((blob) => {
                            const reader = new FileReader();
                            reader.onload = () => resolve(reader.result);
                            reader.readAsDataURL(blob);
                        }, 'image/jpeg', 0.88);
                    };
                    
                    // Muat 9 tile secara parallel (tile yang sama dengan Leaflet/OSM)
                    tiles.forEach((tile) => {
                        const tileImg = new Image();
                        tileImg.crossOrigin = 'anonymous';
                        tileImg.onload = () => {
                            // Posisi tile dalam koordinat world pixel, diskalakan ke tileSize;
                            // titik GPS (worldX/worldY) tepat di tengah kotak peta
                            const drawX = mapX + mapSize / 2 + (tile.x - worldX) * tileSize;
                            const drawY = mapY + mapSize / 2 + (tile.y - worldY) * tileSize;
                            
                            // Clip agar tile tidak luber keluar kotak peta
                            ctx.save();
                            ctx.beginPath();
                            ctx.rect(mapX, mapY, mapSize, mapSize);
                            ctx.clip();
                            ctx.drawImage(tileImg, drawX, drawY, tileSize, tileSize);
                            ctx.restore();
                            loadedTiles++;
                            if (loadedTiles === tiles.length) {
                                finishWatermark();
                            }
                        };
                        tileImg.onerror = () => {
                            loadedTiles++;
                            if (loadedTiles === tiles.length) {
                                finishWatermark();
                            }
                        };
                        tileImg.src = `https://tile.openstreetmap.org/${zoom}/${tile.x}/${tile.y}.png`;
                    });
                    
                    // Fallback: selesaikan watermark walau ada tile yang gagal (3.5 detik)
                    setTimeout(finishWatermark, 3500);
                };
                img.onerror = () => {
                    // Fallback: pakai foto asli jika gagal load
                    resolve(this.photo.dataUrl);
                };
                img.src = this.photo.dataUrl;
            });
        },

        // Helper: gambar rounded rectangle
        roundRect(ctx, x, y, width, height, radius) {
            ctx.beginPath();
            ctx.moveTo(x + radius, y);
            ctx.lineTo(x + width - radius, y);
            ctx.quadraticCurveTo(x + width, y, x + width, y + radius);
            ctx.lineTo(x + width, y + height - radius);
            ctx.quadraticCurveTo(x + width, y + height, x + width - radius, y + height);
            ctx.lineTo(x + radius, y + height);
            ctx.quadraticCurveTo(x, y + height, x, y + height - radius);
            ctx.lineTo(x, y + radius);
            ctx.quadraticCurveTo(x, y, x + radius, y);
            ctx.closePath();
        },

        // Fetch alamat dari koordinat (reverse geocoding via Nominatim)
        async fetchAddress(lat, lng) {
            try {
                const response = await fetch(
                    `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`,
                    {
                        headers: {
                            'User-Agent': 'sistem-genta/1.0',
                        },
                    }
                );
                if (!response.ok) return null;
                
                const data = await response.json();
                if (data && data.display_name) {
                    // Ambil alamat yang lebih pendek (hapus bagian yang tidak perlu)
                    const parts = data.display_name.split(', ');
                    // Ambil 3-4 bagian pertama yang biasanya lebih relevan
                    return parts.slice(0, 4).join(', ');
                }
                return null;
            } catch (err) {
                console.warn('Gagal fetch alamat:', err);
                return null;
            }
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

                // LANGSUNG generate watermark dari foto asli (tanpa GPS)
                this.generateWatermarkSync(dataUrl).then((watermarkedUrl) => {
                    if (watermarkedUrl && this.photo && this.photo.id === photoId) {
                        this.photo.previewUrl = watermarkedUrl;
                    }
                });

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

                // Reverse geocode untuk dapat alamat (opsional, tidak blocking)
                this.fetchAddress(lat, lng).then((address) => {
                    if (address && this.photo && this.photo.id === photoId) {
                        this.photo.address = address;
                        // Re-generate watermark dengan alamat
                        this.generateWatermarkedPhoto().then((watermarkedUrl) => {
                            if (watermarkedUrl && this.photo && this.photo.id === photoId) {
                                this.photo.previewUrl = watermarkedUrl;
                            }
                        });
                    }
                });

                // Generate watermark REAL-TIME setelah GPS siap
                this.generateWatermarkedPhoto().then((watermarkedUrl) => {
                    if (watermarkedUrl && this.photo && this.photo.id === photoId) {
                        this.photo.previewUrl = watermarkedUrl;
                    }
                });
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
            // Clear preview URL saat hapus foto
            if (this.photo?.previewUrl) {
                delete this.photo.previewUrl;
            }
            this.photo = null;
            this.$refs.photoInput.value = '';
        },

        async openPreview() {
            if (!this.photo?.dataUrl) {
                return;
            }
            
            this.previewOpen = true;
            document.body.style.overflow = 'hidden';
        },

        closePreview() {
            this.previewOpen = false;
            document.body.style.overflow = '';
        },

        async submit() {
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
            
            // Generate watermark burned-in untuk foto yang dikirim
            const watermarkedUrl = await this.generateWatermarkedPhoto();
            if (watermarkedUrl) {
                this.photo.previewUrl = watermarkedUrl;
            }
            
            // Kirim foto MENTAH ke server (watermark dibuat di server)
            // Foto yang ditampilkan di preview sudah burned-in, tapi yang dikirim tetap mentah
            // untuk konsistensi dengan server-side watermark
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
