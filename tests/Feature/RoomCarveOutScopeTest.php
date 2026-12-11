<?php

use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Carve-out issue #87 (disetujui Ultron): Laporan & CctvAnomalyReport belum
 * room-scoped di level policy (issue follow-up #103), tapi lapis RoomScope
 * tunggal harus terus menjaga isolasi lintas-room. Tes ini mengunci perilaku
 * itu: data room lain tetap 404 lewat route, bukan bocor.
 */
beforeEach(function () {
    $this->roomA = Room::factory()->create(['kode' => 'room-a', 'is_active' => true]);
    $this->roomB = Room::factory()->create(['kode' => 'room-b', 'is_active' => true]);

    $this->pimpinan = User::factory()->create(['role' => 'pimpinan']);
    UserRoomRole::query()->create([
        'user_id' => $this->pimpinan->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'laporan',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $this->pimpinan->setActiveRoom($this->roomA->id);

    $this->dapurA = Dapur::factory()->create(['room_id' => $this->roomA->id]);
    $this->dapurB = Dapur::factory()->create(['room_id' => $this->roomB->id]);

    $pengawas = User::factory()->pengawas()->create();

    $this->laporanA = Laporan::factory()->create([
        'dapur_id' => (string) $this->dapurA->id,
        'created_by' => (string) $pengawas->id,
        'room_id' => $this->roomA->id,
    ]);
    $this->laporanB = Laporan::factory()->create([
        'dapur_id' => (string) $this->dapurB->id,
        'created_by' => (string) $pengawas->id,
        'room_id' => $this->roomB->id,
    ]);

    $this->cctvB = Cctv::factory()->create(['dapur_id' => (string) $this->dapurB->id, 'room_id' => $this->roomB->id]);
    $this->anomalyB = CctvAnomalyReport::factory()->create([
        'cctv_id' => (string) $this->cctvB->id,
        'room_id' => $this->roomB->id,
    ]);
});

test('pimpinan aktif room A: GET laporan room B tetap 404 (carve-out RoomScope, issue #103)', function () {
    $this->actingAs($this->pimpinan)
        ->get(route('pimpinan.laporan.show', $this->laporanB))
        ->assertNotFound();
});

test('pimpinan aktif room A: GET laporan room A sendiri tetap tampil (kontrol)', function () {
    $this->actingAs($this->pimpinan)
        ->get(route('pimpinan.laporan.show', $this->laporanA))
        ->assertOk();
});

test('pimpinan aktif room A: GET cctv-anomaly room B tetap 404 (carve-out RoomScope, issue #103)', function () {
    $this->actingAs($this->pimpinan)
        ->get(route('pimpinan.cctv-anomalies.show', $this->anomalyB))
        ->assertNotFound();
});
