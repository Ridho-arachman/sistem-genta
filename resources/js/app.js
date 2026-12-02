import Alpine from 'alpinejs';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

window.Alpine = Alpine;
window.L = L;

// Global
import './components/bootstrap.js';
import './components/ui.js';

// Komponen Blade yang dipakai lintas halaman
import './components/kitchen-filter.js';
import './components/public-map.js';
import './components/cctv-autocomplete.js';
import './components/cctv-dapur-select.js';
import './components/cctv-filter.js';
import './components/anomaly-filter.js';
import './components/dapur-multi-select.js';
import './components/dapur-form.js';
import './components/hls-player.js';
import './components/confirm-submit.js';
import './components/photo-preview.js';
import './components/password-visibility.js';

// Satu file per halaman
import './pages/home.js';
import './pages/auth/login.js';
import './pages/auth/reset-password.js';
import './pages/admin/users-form.js';
import './pages/admin/settings.js';
import './pages/admin/dashboard.js';
import './pages/admin/laporan-index.js';
import './pages/admin/dapurs-index.js';
import './pages/admin/cctv-anomalies-print.js';
import './pages/pengawas/inspeksi.js';

Alpine.start();
