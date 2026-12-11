<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Invariant produksi: permission module.* selalu ada (PermissionSeeder).
        // Policy dapur membaca module.dapur; tanpa baris ini hasPermissionTo()
        // melempar PermissionDoesNotExist instead of gagal fail-closed.
        if (! Schema::hasTable('permissions')) {
            return;
        }

        foreach ([
            'module.users',
            'module.dapur',
            'module.cctv',
            'module.cctv_anomalies',
            'module.reports',
            'module.settings',
            'module.berita',
            'module.pegawai',
            'module.organisasi',
        ] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
    }
}
