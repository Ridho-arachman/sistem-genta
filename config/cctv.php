<?php

return [
    // Base URL HLS dari media server (MediaMTX), mis. http://mediamtx.local:8888.
    // URL stream diturunkan dari stream_key kamera.
    'hls_base' => env('CCTV_HLS_BASE'),

    // Base URL HLS untuk probe dari DALAM container (health check queue). Beda
    // dari hls_base ketika aplikasi jalan di Docker: browser di host memanggil
    // 127.0.0.1:8888, sedangkan container wajib memanggil hostname service
    // (http://mediamtx:8888) — 127.0.0.1 dari dalam container adalah dirinya
    // sendiri. Kosong = fallback ke hls_base (perilaku lama, dev non-Docker).
    'hls_base_internal' => env('CCTV_HLS_BASE_INTERNAL'),

    // Base URL WebRTC dari MediaMTX (mengaktifkan WHEP), mis. http://mediamtx.local:8889.
    // Saat kosong, profiler hanya memakai HLS.
    'webrtc_base' => env('CCTV_WEBRTC_BASE', 'http://127.0.0.1:8889'),

    'mediamtx' => [
        // Control API MediaMTX, mis. http://mediamtx.local:9997. Kosong = dinonaktifkan.
        'api' => env('CCTV_MEDIAMTX_API'),
        'username' => env('CCTV_MEDIAMTX_USER'),
        'password' => env('CCTV_MEDIAMTX_PASS'),
        // Alamat RTSP MediaMTX untuk path turunan (kamera dengan RTSP URL sama).
        'rtsp' => env('CCTV_MEDIAMTX_RTSP', 'rtsp://127.0.0.1:8554'),
        // Token shared webhook MediaMTX (hook runOnAvailable/runOnUnavailable,
        // issue #151). Kosong = endpoint internal menolak semua event (fail closed).
        'webhook_token' => env('CCTV_WEBHOOK_TOKEN'),
    ],

    // Timeout probe RTSP (detik) saat health check.
    'probe_timeout' => (int) env('CCTV_PROBE_TIMEOUT', 8),

    'ffprobe' => env('CCTV_FFPROBE', 'ffprobe'),

    // Rekonsiliasi MediaMTX terjadwal (issue #153 tahap 2). Cadence 2-5 menit
    // sesuai SLA deteksi; chunk re-register/probe memuat siklus dalam cadence
    // (angka beban: temuan #150 — ~22 ms per registrasi, paths/list ~364 B/item).
    'reconcile' => [
        'every_minutes' => (int) env('CCTV_RECONCILE_EVERY_MINUTES', 2),
        'reregister_chunk' => (int) env('CCTV_REREGISTER_CHUNK', 200),
        'probe_chunk' => (int) env('CCTV_PROBE_CHUNK', 50),
    ],

    // State machine flapping: strike berurutan sebelum transisi status,
    // cooldown alert per kamera (jendela unique CctvAlertJob / CctvDapurAlertJob).
    'flapping' => [
        'failure_threshold' => (int) env('CCTV_FAILURE_THRESHOLD', 3),
        // 1 = parity sistem lama (sukses pertama langsung online); proteksi
        // flapping ada di threshold kegagalan + cooldown alert.
        'recovery_threshold' => (int) env('CCTV_RECOVERY_THRESHOLD', 1),
        'alert_cooldown_minutes' => (int) env('CCTV_ALERT_COOLDOWN_MINUTES', 5),
    ],

    // Alert agregat per dapur (issue #152 tahap 3): jendela delay agregasi —
    // kamera yang mati bersamaan (burst) terhitung dalam SATU notifikasi;
    // cooldown antar-notifikasi per dapur = flapping.alert_cooldown_minutes.
    'alerts' => [
        'aggregate_seconds' => (int) env('CCTV_ALERT_AGGREGATE_SECONDS', 60),
    ],
];
