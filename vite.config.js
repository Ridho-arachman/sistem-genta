import { existsSync } from "node:fs";
import tailwindcss from "@tailwindcss/vite";
import laravel from "laravel-vite-plugin";
import { bunny } from "laravel-vite-plugin/fonts";
import { defineConfig, loadEnv } from "vite";

const env = loadEnv(process.env.NODE_ENV ?? "development", process.cwd(), "");

// Polling wajib di Docker (bind-mount Windows 9p: event fs tidak tembus ke container)
// dan di host Windows (chokidar 3: fs events unavailable, FsEventsHandler.canUse() = false).
// Di host Linux/macOS event native jalan, polling tidak diperlukan. Diukur issue #148
// + verdict E.D.I.T.H PR #167: tanpa polling di host Windows, watcher completely nonaktif.
const inDocker = existsSync("/.dockerenv");
const isWin32 = process.platform === "win32";

export default defineConfig({
    plugins: [
        laravel({
            input: ["resources/css/app.css", "resources/js/app.js"],
            refresh: true,
            fonts: [
                bunny("Instrument Sans", {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        host: "0.0.0.0",
        port: 5173,
        cors: true,
        // Origin publik = nginx satu pintu (APP_URL, issue #171). Vite membake
        // SEMUA URL asset dev (font/image via CSS url(), import asset via JS)
        // dengan prefix server.origin — jika diarahkan ke dev server internal
        // (:5173) browser mendapat URL absolut lintas-origin -> CORS blocked
        // dari origin nginx (:8000). Dengan APP_URL, URL asset same-origin dan
        // terlayani lewat nginx. JANGAN dikembalikan ke :5173.
        // (laravel-vite-plugin juga memakai nilai ini untuk public/hot; tanpa
        // origin eksplisit plugin jatuh ke resolveDevServerUrl() = 0.0.0.0:5173.)
        origin: env.APP_URL,
        watch: {
            usePolling: inDocker || isWin32,
            // vendor/ (11k+ file PHP), storage/ (log yang terus berubah),
            // public/build/ (hasil npm run build), android/ (proyek Capacitor),
            // tests/ + database/ (Pest & migrasi — tanpa source frontend) bukan
            // sumber HMR tapi ikut ter-scan dari root: tanpa di-ignore, polling
            // me-stat semuanya per interval -> stat-storm CPU saat idle
            // (41-50% terukur sebelum fix, issue #148).
            ignored: [
                "**/vendor/**",
                "**/storage/**",
                "**/public/build/**",
                "**/android/**",
                "**/tests/**",
                "**/database/**",
            ],
            // Interval polling default 100 ms terlalu agresif di atas bind-mount
            // 9p: tiap stat ~0,5 ms CPU dan pipeline jenuh di atas ~600 stat/dtk,
            // jadi CPU plateau meski jumlah file sedikit. 3000 ms masih
            // responsif untuk HMR dev. binaryInterval disamakan supaya file
            // biner tidak ter-poll lebih cepat dari file teks.
            interval: 3000,
            binaryInterval: 3000,
        },
    },
});
