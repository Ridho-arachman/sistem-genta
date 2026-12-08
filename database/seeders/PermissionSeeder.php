<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Membuat izin modul (permission `module.*`) dan memetakan peran default.
 *
 * Mematikan cache permission Spatie selama berjalan agar `hasPermissionTo`
 * reflect hasil terbaru setelah seed.
 */
class PermissionSeeder extends Seeder
{
    /** Izin modul yang tersedia (tidak diubah kecuali menambah modul baru). */
    const MODULE_PERMISSIONS = [
        'module.users' => 'Manajemen Pengguna',
        'module.dapur' => 'Dapur',
        'module.cctv' => 'CCTV',
        'module.cctv_anomalies' => 'Laporan Anomali CCTV',
        'module.reports' => 'Laporan & Inspeksi',
        'module.settings' => 'Pengaturan',
        'module.berita' => 'Berita',
        'module.pegawai' => 'Pegawai',
        'module.organisasi' => 'Organisasi',
    ];

    /** Pemetaan peran default ke daftar izin modul. */
    const ROLE_PERMISSIONS = [
        'admin' => [
            'module.users',
            'module.dapur',
            'module.cctv',
            'module.cctv_anomalies',
            'module.reports',
            'module.settings',
        ],
        'pimpinan' => [
            'module.dapur',
            'module.cctv',
            'module.cctv_anomalies',
            'module.reports',
            'module.pegawai',
        ],
        'pengawas' => [
            'module.reports',
        ],
        'kepala_dapur' => [
            'module.dapur',
            'module.cctv',
            'module.settings',
        ],
        'humas' => [
            'module.berita',
        ],
        'sdm' => [
            'module.pegawai',
        ],
        'organisasi' => [
            'module.organisasi',
        ],
        'mitra' => [
            'module.dapur',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Buat permission modul (idempotent). Semua pakai guard 'web'.
        foreach (array_keys(self::MODULE_PERMISSIONS) as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Pastikan role Spatie ada agar mapping di bawah tidak error.
        foreach (array_keys(self::ROLE_PERMISSIONS) as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        // Sync permission ke setiap role.
        foreach (self::ROLE_PERMISSIONS as $roleName => $permissions) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            $role->syncPermissions($permissions);
        }

        // Sync permission ke user yang sudah ada berdasarkan kolom `role`.
        User::query()->each(function ($user) {
            $permissions = self::ROLE_PERMISSIONS[$user->role] ?? [];
            $user->syncPermissions($permissions);
        });

        // Muat ulang cache izin Spatie agar getPermissionByName selalu menemukan data terbaru dari DB.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
