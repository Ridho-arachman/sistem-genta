<?php

use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Database\Eloquent\LazyLoadingViolationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Grant dapur/viewer di room aktif — pintu DapurController kini fail-closed
 * lewat DapurPolicy (issue #87), jadi pembaca dapur butuh baris matriks 4D.
 * viewAny juga menuntut permission module.dapur (paritas produksi: pimpinan
 * & kepala dapur memegangnya; pengawas hanya butuh ability `view`).
 */
function grantDapurViewer(User $user, bool $withModulePermission = true): void
{
    if ($withModulePermission) {
        $user->givePermissionTo('module.dapur');
    }
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'dapur',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $user->setActiveRoom(Room::ensureDefaultId());
}

/**
 * Grant cctv/viewer di room aktif — pintu CctvAnomalyReportController fail-closed
 * lewat CctvAnomalyReportPolicy (issue #103). Policy-nya matrix-only: tidak
 * menuntut permission module.*, cukup baris matriks 4D.
 */
function grantCctvViewer(User $user): void
{
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'cctv',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $user->setActiveRoom(Room::ensureDefaultId());
}

/**
 * @return array{admin: User, pimpinan: User, kepala: User, pengawas: User, dapur: Dapur}
 */
function auditUsersAndDapur(): array
{
    $dapur = Dapur::factory()->create();

    $pengawas = User::factory()->create(['role' => 'pengawas']);
    $pengawas->dapurs()->sync([(string) $dapur->id]);

    $pimpinan = User::factory()->create(['role' => 'pimpinan']);
    $kepala = User::factory()->create(['role' => 'kepala_dapur', 'dapur_id' => (string) $dapur->id]);

    grantDapurViewer($pimpinan);
    grantDapurViewer($kepala);
    grantDapurViewer($pengawas, false);
    grantCctvViewer($pimpinan);

    return [
        // Paritas produksi: role admin memegang module.dapur (PermissionSeeder).
        'admin' => tap(User::factory()->create(['role' => 'admin']))->givePermissionTo('module.dapur'),
        'pimpinan' => $pimpinan,
        'kepala' => $kepala,
        'pengawas' => $pengawas,
        'dapur' => $dapur,
    ];
}

function seedAuditRows(Dapur $dapur, User $pengawas): array
{
    $cctv = Cctv::factory()->create(['dapur_id' => (string) $dapur->id, 'status' => 'online']);
    Cctv::factory()->create(['dapur_id' => (string) $dapur->id, 'status' => 'offline']);
    $laporan = Laporan::factory()->create(['dapur_id' => (string) $dapur->id, 'created_by' => (string) $pengawas->id]);
    Laporan::factory()->create(['dapur_id' => (string) $dapur->id, 'created_by' => (string) $pengawas->id]);
    $anomaly = CctvAnomalyReport::factory()->count(2)->create(['cctv_id' => (string) $cctv->id])->first();

    return compact('cctv', 'laporan', 'anomaly');
}

test('halaman daftar & dashboard tidak memicu lazy loading', function () {
    ['admin' => $admin, 'pimpinan' => $pimpinan, 'kepala' => $kepala, 'pengawas' => $pengawas, 'dapur' => $dapur]
        = auditUsersAndDapur();
    $seed = seedAuditRows($dapur, $pengawas);
    $cctv = $seed['cctv'];
    $laporan = $seed['laporan'];
    $anomaly = $seed['anomaly'];

    // Satu klaim tes: jika view masih membaca relasi yang tidak di-eager load,
    // halaman itu melempar LazyLoadingViolationException alih-alih menambah query per baris.
    Model::preventLazyLoading(true);

    $visit = function (string $url, User $user, ?string $userAgent = null) {
        try {
            $request = $this->actingAs($user);
            if ($userAgent !== null) {
                $request = $request->withHeaders(['User-Agent' => $userAgent]);
            }

            $request->get($url)->assertOk();
        } catch (LazyLoadingViolationException $e) {
            throw new RuntimeException($url.' mem lazy loading: '.$e->getMessage(), 0, $e);
        }
    };

    $visit(route('admin.dashboard'), $admin);
    $visit(route('admin.users'), $admin);
    $visit(route('admin.users.archive'), $admin);
    $visit(route('admin.users.edit', $pengawas), $admin);
    $visit(route('admin.cctvs.index'), $admin);
    $visit(route('admin.cctvs.show', $cctv), $admin);
    $visit(route('admin.cctvs.edit', $cctv), $admin);
    $visit(route('admin.cctv-anomalies.index'), $admin);
    $visit(route('admin.cctv-anomalies.show', $anomaly->id), $admin);
    $visit(route('admin.dapurs.index'), $admin);
    $visit(route('admin.dapurs.show', $dapur), $admin);
    $visit(route('admin.dapurs.edit', $dapur), $admin);
    $visit(route('admin.laporan.index'), $admin);
    $visit(route('admin.laporan.show', $laporan), $admin);
    $visit(route('admin.inspeksi.index'), $admin);
    $visit(route('pimpinan.dashboard'), $pimpinan);
    $visit(route('pimpinan.cctvs.index'), $pimpinan);
    $visit(route('pimpinan.cctvs.show', $cctv), $pimpinan);
    $visit(route('pimpinan.cctv-anomalies.index'), $pimpinan);
    $visit(route('pimpinan.cctv-anomalies.show', $anomaly), $pimpinan);
    $visit(route('pimpinan.dapurs.index'), $pimpinan);
    $visit(route('pimpinan.dapurs.show', $dapur), $pimpinan);
    $visit(route('pimpinan.inspeksi.index'), $pimpinan);
    $visit(route('kepala-dapur.dashboard'), $kepala, 'GentaCapacitor');
    $visit(route('kepala-dapur.cctvs.index'), $kepala, 'GentaCapacitor');
    $visit(route('kepala-dapur.cctvs.show', $cctv), $kepala, 'GentaCapacitor');
    $visit(route('kepala-dapur.dapurs.show', $dapur), $kepala, 'GentaCapacitor');
    $visit(route('pengawas.dashboard'), $pengawas, 'GentaCapacitor');
    $visit(route('pengawas.laporan.index'), $pengawas, 'GentaCapacitor');
    $visit(route('pengawas.laporan.show', $laporan->id), $pengawas, 'GentaCapacitor');
    $visit(route('pengawas.dapurs.show', $dapur), $pengawas, 'GentaCapacitor');
    $visit(route('pengawas.inspeksi.index'), $pengawas, 'GentaCapacitor');
});

afterEach(function () {
    Model::preventLazyLoading(false);
});
