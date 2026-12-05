<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PortalController extends Controller
{
    /**
     * Portal launcher: menampilkan kartu modul yang diizinkan pengguna.
     * Hanya akun web yang boleh (dipaksa oleh restrict.platform); mobile
     * tetap menggunakan alur aplikasinya sendiri.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $modules = [
            [
                'key' => 'users',
                'label' => 'Manajemen Pengguna',
                'icon' => 'users',
                'description' => 'Kelola akun, role, dan izin modul pengguna.',
                'permission' => 'module.users',
                'route' => 'admin.users',
            ],
            [
                'key' => 'dapur',
                'label' => 'Dapur',
                'icon' => 'building',
                'description' => 'Kelola data dapur, wilayah, dan status operasional.',
                'permission' => 'module.dapur',
                'route' => $user->isPimpinan() ? 'pimpinan.dapurs.index' : 'admin.dapurs.index',
            ],
            [
                'key' => 'cctv',
                'label' => 'CCTV',
                'icon' => 'camera',
                'description' => 'Registrasi kamera, health check, dan live preview.',
                'permission' => 'module.cctv',
                'route' => $user->isPimpinan() ? 'pimpinan.cctvs.index' : 'admin.cctvs.index',
            ],
            [
                'key' => 'anomali',
                'label' => 'Laporan Anomali CCTV',
                'icon' => 'alert-triangle',
                'description' => 'Pantau dan tangani laporan anomali kamera.',
                'permission' => 'module.cctv_anomalies',
                'route' => $user->isPimpinan() ? 'pimpinan.cctv-anomalies.index' : 'admin.cctv-anomalies.index',
            ],
            [
                'key' => 'laporan',
                'label' => 'Laporan & Inspeksi',
                'icon' => 'file-text',
                'description' => 'Buat, pantau, dan ekspor laporan pengawasan.',
                'permission' => 'module.reports',
                'route' => $user->isPimpinan() ? 'pimpinan.laporan.index' : 'admin.laporan.index',
            ],
            [
                'key' => 'settings',
                'label' => 'Pengaturan',
                'icon' => 'sliders-h',
                'description' => 'Pengaturan aplikasi dan profil akun.',
                'permission' => 'module.settings',
                'route' => $user->isKepalaDapur() ? 'kepala-dapur.settings' : 'admin.settings',
            ],
        ];

        $allowed = [];
        foreach ($modules as $module) {
            if (Gate::allows($module['permission'])) {
                $allowed[] = $module;
            }
        }

        return view('portal.index', [
            'modules' => $allowed,
            'hasModules' => count($allowed) > 0,
        ]);
    }
}
