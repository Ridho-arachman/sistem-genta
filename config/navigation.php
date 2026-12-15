<?php

// Konfigurasi menu sidebar per peran. Layout (admin & kepala dapur) hanya
// membaca dari sini — label, route, dan match mengikuti definisi route.
// Item "Data Dapur" kepala dapur menyesuaikan dapur yang ditugaskan ke
// user saat render (lihat layouts).

return [

    'admin' => [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'squares-2x2', 'match' => 'admin.dashboard'],
        ['label' => 'Data Dapur', 'route' => 'admin.dapurs.index', 'icon' => 'home', 'match' => 'admin.dapurs*'],
        [
            'label' => 'Monitoring CCTV',
            'icon' => 'video',
            'match' => ['admin.cctvs.*', 'admin.cctv-anomalies.*'],
            'children' => [
                ['label' => 'Daftar CCTV', 'route' => 'admin.cctvs.index', 'icon' => 'video', 'match' => 'admin.cctvs.index'],
                ['label' => 'Laporan Anomali CCTV', 'route' => 'admin.cctv-anomalies.index', 'icon' => 'alert-circle', 'match' => 'admin.cctv-anomalies*'],
            ],
        ],
        ['label' => 'Laporan Pengawasan', 'route' => 'admin.laporan.index', 'icon' => 'document-text', 'match' => 'admin.laporan*'],
        ['label' => 'Manajemen Pengguna', 'route' => 'admin.users', 'icon' => 'users', 'match' => 'admin.users*'],
    ],

    'pimpinan' => [
        ['label' => 'Dashboard', 'route' => 'pimpinan.dashboard', 'icon' => 'squares-2x2', 'match' => 'pimpinan.dashboard'],
        ['label' => 'Data Dapur', 'route' => 'pimpinan.dapurs.index', 'icon' => 'home', 'match' => 'pimpinan.dapurs*'],
        ['label' => 'Monitoring CCTV', 'route' => 'pimpinan.cctvs.index', 'icon' => 'video', 'match' => ['pimpinan.cctvs.*', 'pimpinan.cctv-anomalies.*']],
        ['label' => 'Laporan Anomali CCTV', 'route' => 'pimpinan.cctv-anomalies.index', 'icon' => 'alert-circle', 'match' => 'pimpinan.cctv-anomalies*'],
        ['label' => 'Inspeksi', 'route' => 'pimpinan.inspeksi.index', 'icon' => 'document-text', 'match' => 'pimpinan.inspeksi*'],
        ['label' => 'Laporan Pengawasan', 'route' => 'pimpinan.laporan.index', 'icon' => 'clipboard', 'match' => 'pimpinan.laporan*'],
    ],

    'kepala_dapur' => [
        ['label' => 'Dashboard', 'route' => 'kepala-dapur.dashboard', 'icon' => 'squares-2x2', 'match' => 'kepala-dapur.dashboard'],
        ['label' => 'Data Dapur', 'route' => 'kepala-dapur.dapurs.index', 'icon' => 'home', 'params' => [], 'match' => 'kepala-dapur.dapurs*'],
        ['label' => 'Monitoring CCTV', 'route' => 'kepala-dapur.cctvs.index', 'icon' => 'video', 'match' => 'kepala-dapur.cctvs*'],
    ],

    'system_items' => [
        'admin' => [
            ['label' => 'Pengaturan', 'route' => 'admin.settings', 'icon' => 'cog', 'match' => 'admin.settings'],
        ],
        'kepala_dapur' => [
            ['label' => 'Pengaturan', 'route' => 'kepala-dapur.settings', 'icon' => 'cog', 'match' => 'kepala-dapur.settings'],
        ],
    ],

    'profile_routes' => [
        'admin' => 'admin.settings.profile',
        'kepala_dapur' => 'kepala-dapur.settings',
    ],

];
