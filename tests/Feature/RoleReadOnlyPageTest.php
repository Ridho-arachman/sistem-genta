<?php

use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Halaman yang dibaca pimpinan/kepala-dapur memakai view admin yang sama,
 * jadi link & aksi di dalamnya harus memakai prefix rute aktif — bukan `admin.*`
 * yang hanya bisa dibuka role admin.
 */
function normalizeHtml(string $html): string
{
    // Blade/JSON escape forward slash di dalam atribut Alpine (@js), bandingkan wajar.
    return str_replace('\\/', '/', $html);
}

function assertNoAdminUrl(string $html): void
{
    $html = normalizeHtml($html);

    expect($html)
        ->not->toContain('href="/admin/')
        ->not->toContain('action="/admin/')
        ->not->toContain('route(\'admin.');
}

test('pimpinan dapur list links to pimpinan dapur detail', function () {
    $dapur = Dapur::factory()->create();
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);
    // Pintu DapurController fail-closed lewat matriks 4D (issue #87).
    $pimpinan->givePermissionTo('module.dapur');
    UserRoomRole::query()->create([
        'user_id' => $pimpinan->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'dapur',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $pimpinan->setActiveRoom(Room::ensureDefaultId());

    $response = $this->actingAs($pimpinan)->get(route('pimpinan.dapurs.index'));

    $response->assertOk()->assertSee($dapur->nama);
    expect(normalizeHtml($response->getContent()))
        ->toContain(route('pimpinan.dapurs.show', ':id', false));
    assertNoAdminUrl($response->getContent());
});

test('pimpinan cctv-anomalies index shows no admin links or update form', function () {
    $dapur = Dapur::factory()->create();
    $cctv = Cctv::factory()->create(['dapur_id' => $dapur->id, 'nama' => 'Kamera Depan']);
    CctvAnomalyReport::factory()->create(['cctv_id' => $cctv->id]);
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);

    // Pintu CctvAnomalyReportController fail-closed lewat CctvAnomalyReportPolicy (isu #103).
    UserRoomRole::query()->create([
        'user_id' => $pimpinan->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'cctv',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $pimpinan->setActiveRoom(Room::ensureDefaultId());

    $response = $this->actingAs($pimpinan)->get(route('pimpinan.cctv-anomalies.index'));

    $response->assertOk()
        ->assertSee('Kamera Depan')
        ->assertDontSee('Buat Laporan');
    assertNoAdminUrl($response->getContent());
});

test('pimpinan cctv-anomalies show renders content without update form', function () {
    $dapur = Dapur::factory()->create();
    $cctv = Cctv::factory()->create(['dapur_id' => $dapur->id, 'nama' => 'Kamera Belakang']);
    $anomaly = CctvAnomalyReport::factory()->create(['cctv_id' => $cctv->id, 'description' => 'Kabel terputus']);
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);

    // Pintu CctvAnomalyReportController fail-closed lewat CctvAnomalyReportPolicy (isu #103).
    UserRoomRole::query()->create([
        'user_id' => $pimpinan->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'cctv',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $pimpinan->setActiveRoom(Room::ensureDefaultId());

    $response = $this->actingAs($pimpinan)->get(route('pimpinan.cctv-anomalies.show', $anomaly));

    $response->assertOk()
        ->assertSee('Kabel terputus')
        ->assertSee(route('pimpinan.cctv-anomalies.index', [], false), false)
        ->assertDontSee('method="POST"');
    assertNoAdminUrl($response->getContent());
});

test('kepala-dapur tidak dapat mengakses halaman anomali CCTV', function () {
    $dapur = Dapur::factory()->create();
    $cctv = Cctv::factory()->create(['dapur_id' => $dapur->id, 'nama' => 'Kamera Dapur']);
    CctvAnomalyReport::factory()->create(['cctv_id' => $cctv->id]);
    $kepalaDapur = User::factory()->create(['role' => 'kepala_dapur', 'dapur_id' => $dapur->id]);

    // Halaman anomali CCTV hanya untuk admin dan pimpinan, bukan kepala dapur.
    $response = $this->withHeaders(['User-Agent' => 'GentaCapacitor'])
        ->actingAs($kepalaDapur)
        ->get(route('admin.cctv-anomalies.index'));

    $response->assertForbidden();
});

test('read-only anomaly empty state hides admin create link', function () {
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);

    // Pintu CctvAnomalyReportController fail-closed lewat CctvAnomalyReportPolicy (isu #103).
    UserRoomRole::query()->create([
        'user_id' => $pimpinan->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'cctv',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $pimpinan->setActiveRoom(Room::ensureDefaultId());

    $response = $this->actingAs($pimpinan)->get(route('pimpinan.cctv-anomalies.index'));

    $response->assertOk()
        ->assertSee('Belum Ada Laporan Anomali')
        ->assertDontSee('Buat Laporan Pertama');
    assertNoAdminUrl($response->getContent());
});

test('pimpinan cctv list links to pimpinan cctv detail', function () {
    $dapur = Dapur::factory()->create();
    Cctv::factory()->create(['dapur_id' => $dapur->id, 'nama' => 'Kamera Sisi']);
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);

    $response = $this->actingAs($pimpinan)->get(route('pimpinan.cctvs.index'));

    $response->assertOk()
        ->assertSee('Kamera Sisi')
        ->assertDontSee('Laporkan anomali');
    assertNoAdminUrl($response->getContent());
});

test('kepala-dapur cctv list only shows assigned dapur', function () {
    $dapur = Dapur::factory()->create();
    $lain = Dapur::factory()->create(['nama' => 'Dapur Lain']);
    Cctv::factory()->create(['dapur_id' => $dapur->id, 'nama' => 'Kamera Depan']);
    Cctv::factory()->create(['dapur_id' => $lain->id, 'nama' => 'Kamera Dapur Lain']);
    $kepalaDapur = User::factory()->create(['role' => 'kepala_dapur', 'dapur_id' => $dapur->id]);

    $response = $this->withHeaders(['User-Agent' => 'GentaCapacitor'])
        ->actingAs($kepalaDapur)
        ->get(route('kepala-dapur.cctvs.index'));

    $response->assertOk()
        ->assertSee('Kamera Depan')
        ->assertDontSee('Kamera Dapur Lain');
    assertNoAdminUrl($response->getContent());
});

test('pimpinan inspeksi list hides laporan detail link', function () {
    Dapur::factory()->create();
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);

    $response = $this->actingAs($pimpinan)->get(route('pimpinan.inspeksi.index'));

    $response->assertOk()->assertSee('Inspeksi Dapur');
    assertNoAdminUrl($response->getContent());
});

test('pimpinan can export monitoring data as xlsx and pdf', function () {
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);

    // Pintu export cctv-anomalies fail-closed lewat CctvAnomalyReportPolicy (isu #103).
    UserRoomRole::query()->create([
        'user_id' => $pimpinan->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'cctv',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $pimpinan->setActiveRoom(Room::ensureDefaultId());

    $this->actingAs($pimpinan)->get(route('pimpinan.dapurs.export', ['format' => 'xlsx']))->assertOk();
    $this->actingAs($pimpinan)->get(route('pimpinan.dapurs.export', ['format' => 'pdf']))->assertOk();
    $this->actingAs($pimpinan)->get(route('pimpinan.cctvs.export', ['format' => 'xlsx']))->assertOk();
    $this->actingAs($pimpinan)->get(route('pimpinan.cctvs.export', ['format' => 'pdf']))->assertOk();
    $this->actingAs($pimpinan)->get(route('pimpinan.inspeksi.export', ['format' => 'xlsx']))->assertOk();
    $this->actingAs($pimpinan)->get(route('pimpinan.inspeksi.export', ['format' => 'pdf']))->assertOk();
    $this->actingAs($pimpinan)->get(route('pimpinan.laporan.export', ['format' => 'xlsx']))->assertOk();
    $this->actingAs($pimpinan)->get(route('pimpinan.laporan.export', ['format' => 'pdf']))->assertOk();
    $this->actingAs($pimpinan)->get(route('pimpinan.cctv-anomalies.export', ['format' => 'xlsx']))->assertOk();
    $this->actingAs($pimpinan)->get(route('pimpinan.cctv-anomalies.export', ['format' => 'pdf']))->assertOk();
});

test('pimpinan cannot access admin settings or user management', function () {
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);

    $this->actingAs($pimpinan)->get('/admin/users')->assertForbidden();
    $this->actingAs($pimpinan)->get('/admin/settings')->assertForbidden();
});

test('pimpinan dashboard hides Sistem section and Pengaturan menu', function () {
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);

    $response = $this->actingAs($pimpinan)->get(route('pimpinan.dashboard'));

    $response->assertOk();
    expect($response->getContent())
        ->not->toContain('>Sistem<')
        ->not->toContain('Pengaturan');
});

test('admin dashboard shows portal shell: module switcher, portal link, and Pengaturan menu', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk();
    expect($response->getContent())
        ->toContain('Pindah Modul') // pengalih modul di header portal
        ->toContain(route('portal')) // tautan portal di header + subnav
        ->toContain('Pengaturan'); // menu akun (modal profil admin)
});
