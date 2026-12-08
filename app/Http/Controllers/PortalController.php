<?php

namespace App\Http\Controllers;

use App\Models\User;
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
        $allowed = self::allowedModules($request->user());

        return view('portal.index', [
            'modules' => $allowed,
            'hasModules' => count($allowed) > 0,
        ]);
    }

    /**
     * Definisi semua modul portal. Dipakai bersama oleh halaman /portal
     * dan header shell web (pengalih modul), supaya selalu konsisten.
     */
    public static function allModules(User $user): array
    {
        return [
            [
                'key' => 'users',
                'label' => 'Manajemen Pengguna',
                'icon' => 'users',
                'description' => 'Kelola akun, role, dan izin modul pengguna.',
                'permission' => 'module.users',
                'route' => 'admin.users',
                'match' => ['admin.users*'],
            ],
            [
                'key' => 'dapur',
                'label' => 'Dapur',
                'icon' => 'building',
                'description' => 'Kelola data dapur, wilayah, dan status operasional.',
                'permission' => 'module.dapur',
                'route' => $user->isPimpinan() ? 'pimpinan.dapurs.index' : 'admin.dapurs.index',
                'match' => ['admin.dapurs*', 'pimpinan.dapurs*'],
            ],
            [
                'key' => 'cctv',
                'label' => 'CCTV',
                'icon' => 'video',
                'description' => 'Registrasi kamera, health check, dan live preview.',
                'permission' => 'module.cctv',
                'route' => $user->isPimpinan() ? 'pimpinan.cctvs.index' : 'admin.cctvs.index',
                'match' => ['admin.cctvs*', 'pimpinan.cctvs*'],
            ],
            [
                'key' => 'anomali',
                'label' => 'Laporan Anomali CCTV',
                'icon' => 'warning',
                'description' => 'Pantau dan tangani laporan anomali kamera.',
                'permission' => 'module.cctv_anomalies',
                'route' => $user->isPimpinan() ? 'pimpinan.cctv-anomalies.index' : 'admin.cctv-anomalies.index',
                'match' => ['admin.cctv-anomalies*', 'pimpinan.cctv-anomalies*'],
            ],
            [
                'key' => 'laporan',
                'label' => 'Laporan & Inspeksi',
                'icon' => 'document-text',
                'description' => 'Buat, pantau, dan ekspor laporan pengawasan.',
                'permission' => 'module.reports',
                'route' => $user->isPimpinan() ? 'pimpinan.laporan.index' : 'admin.laporan.index',
                'match' => ['admin.laporan*', 'pimpinan.laporan*', 'admin.inspeksi*', 'pimpinan.inspeksi*'],
            ],
            [
                'key' => 'settings',
                'label' => 'Pengaturan',
                'icon' => 'cog',
                'description' => 'Pengaturan aplikasi dan profil akun.',
                'permission' => 'module.settings',
                'route' => 'admin.settings',
                'match' => ['admin.settings*'],
            ],
            [
                'key' => 'berita',
                'label' => 'Manajemen Berita',
                'icon' => 'newspaper',
                'description' => 'Kelola berita dan informasi divisi Humas.',
                'permission' => 'module.berita',
                'route' => 'ruang.show',
                'route_params' => ['divisi' => 'humas'],
                'match' => ['ruang.show'],
            ],
            [
                'key' => 'pegawai',
                'label' => 'Data Pegawai',
                'icon' => 'user',
                'description' => 'Kelola data pegawai divisi SDM.',
                'permission' => 'module.pegawai',
                'route' => 'ruang.show',
                'route_params' => ['divisi' => 'sdm'],
                'match' => ['ruang.show'],
            ],
            [
                'key' => 'organisasi',
                'label' => 'Unit Organisasi',
                'icon' => 'building-office',
                'description' => 'Kelola unit organisasi divisi Organisasi.',
                'permission' => 'module.organisasi',
                'route' => 'ruang.show',
                'route_params' => ['divisi' => 'organisasi'],
                'match' => ['ruang.show'],
            ],
            [
                'key' => 'dapur',
                'label' => 'Dapur',
                'icon' => 'building',
                'description' => 'Kelola data dapur divisi Mitra.',
                'permission' => 'module.dapur',
                'route' => 'ruang.show',
                'route_params' => ['divisi' => 'mitra'],
                'match' => ['ruang.show'],
            ],
        ];
    }

    /**
     * Modul yang diizinkan untuk user (dipakai kartu portal + pengalih modul
     * di header shell web).
     */
    public static function allowedModules(User $user): array
    {
        return array_values(array_filter(
            self::allModules($user),
            fn (array $module) => Gate::allows($module['permission']),
        ));
    }
}
