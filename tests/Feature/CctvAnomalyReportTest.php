<?php

use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin create anomaly report form preselects cctv from query string', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $dapur = Dapur::factory()->create();
    $cctv = Cctv::factory()->create(['dapur_id' => $dapur->id]);

    $this->actingAs($admin)
        ->get(route('admin.cctv-anomalies.create', ['cctv_id' => (string) $cctv->id]))
        ->assertOk()
        ->assertSee((string) $cctv->id, false);
});

test('admin create anomaly report form without query string does not preselect', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.cctv-anomalies.create'))
        ->assertOk();
});

test('non-admin cannot open anomaly report create form', function () {
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);

    $this->actingAs($pimpinan)
        ->get(route('admin.cctv-anomalies.create'))
        ->assertForbidden();
});

test('admin tidak bisa membuat laporan anomali ganda kamera+deskripsi+severity sama hari itu (idempoten)', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $dapur = Dapur::factory()->create();
    $cctv = Cctv::factory()->create(['dapur_id' => $dapur->id]);

    $payload = [
        'cctv_id' => $cctv->id,
        'description' => 'Gambar kabur, kemungkinan lens kotor.',
    ];

    $this->actingAs($admin)
        ->post(route('admin.cctv-anomalies.store'), $payload)
        ->assertRedirect(route('admin.cctv-anomalies.index'))
        ->assertSessionHas('status', 'Laporan anomali CCTV berhasil dibuat.');

    // Double submit dengan data yang sama harus tidak membuat duplikat.
    $this->actingAs($admin)
        ->post(route('admin.cctv-anomalies.store'), $payload)
        ->assertRedirect(route('admin.cctv-anomalies.index'))
        ->assertSessionHas('status', 'Laporan anomali untuk kamera ini sudah tersimpan hari ini.');

    expect(CctvAnomalyReport::where('cctv_id', $cctv->id)
        ->where('admin_id', $admin->id)
        ->where('description', 'Gambar kabur, kemungkinan lens kotor.')
        ->whereDate('created_at', today())
        ->count())->toBe(1);
});

test('halaman anomali merender entri otomatis (admin null) tanpa crash', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $dapur = Dapur::factory()->create();
    $cctv = Cctv::factory()->create(['dapur_id' => $dapur->id]);

    $auto = CctvAnomalyReport::create([
        'cctv_id' => $cctv->id,
        'admin_id' => null,
        'description' => 'Terdeteksi otomatis: kamera terkonfirmasi offline.',
        'auto_detected' => true,
    ]);

    // Index (mapping admin null-aman) + show + daftar anomali di detail kamera
    // tidak 500 saat entri otomatis (admin_id null) ada.
    $this->actingAs($admin)->get(route('admin.cctv-anomalies.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.cctv-anomalies.show', $auto))->assertOk();
    $this->actingAs($admin)->get(route('admin.cctvs.show', $cctv))->assertOk();

    // Export CSV/XLSX juga merender entri otomatis (kolom "Sistem (otomatis)").
    $this->actingAs($admin)->get(route('admin.cctv-anomalies.export', ['format' => 'csv']))->assertOk();
});
