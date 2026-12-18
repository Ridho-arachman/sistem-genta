import { existsSync } from "node:fs";
import tailwindcss from "@tailwindcss/vite";
import laravel from "laravel-vite-plugin";
import { bunny } from "laravel-vite-plugin/fonts";
import { defineConfig, loadEnv } from "vite";

const env = loadEnv(process.env.NODE_ENV ?? "development", process.cwd(), "");

const hostName = (value, fallback) => {
    try {
        return new URL(value.includes("://") ? value : `http://${value}`).hostname || fallback;
    } catch {
        return fallback;
    }
};

// Host LAN diambil dari APP_URL (.env) supaya ganti IP cukup satu tempat.
const devHost = hostName(env.APP_URL ?? "", "localhost");

// Event fs tidak tembus bind-mount Windows (9p) ke container Docker — diukur di
// issue #148: watcher native di container buta (edit file tidak terdeteksi sama
// sekali), jadi polling wajib di Docker; di host (Windows/Linux/macOS) event
// native jalan dan polling tidak diperlukan.
const inDocker = existsSync("/.dockerenv");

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
        origin: `http://${devHost}:5173`,
        watch: {
            usePolling: inDocker,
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
