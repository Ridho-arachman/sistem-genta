<?php

use App\Enums\HasilIndikator;
use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

/**
 * Isu #103: LaporanPolicy & CctvAnomalyReportPolicy kini room-scoped penuh
 * lewat trait AuthorizesRoom (matriks user × room × module × role, fail-closed),
 * bukan lagi sekadar cek role. Laporan mempertahankan aturan kepemilikan
 * pengawas di level policy: pengawas hanya boleh view laporan buatan sendiri.
 *
 * Baris matriks dibuat inline (bukan helper global) supaya tidak bentrok
 * dengan helper RoomPolicyTest.
 */
beforeEach(function () {
    Log::spy();

    $this->roomA = Room::factory()->create(['kode' => 'room-a', 'is_active' => true]);
    $this->roomB = Room::factory()->create(['kode' => 'room-b', 'is_active' => true]);

    $this->dapurA = Dapur::factory()->create(['room_id' => $this->roomA->id]);
    $this->dapurB = Dapur::factory()->create(['room_id' => $this->roomB->id]);
});

// ==================== fail-closed: tanpa baris user_room_roles cocok ====================

test('pengawas tanpa baris user_room_roles ditolak semua pintu LaporanPolicy (fail-closed)', function () {
    $pengawas = User::factory()->pengawas()->create();
    // Laporan milik sendiri di room aktif user: kalau punya grant harusnya lolos,
    // tanpa grant tetap false — yang diuji di sini pintu matriks, bukan kepemilikan.
    $laporan = Laporan::factory()->create([
        'dapur_id' => $this->dapurA->id,
        'created_by' => $pengawas->id,
        'room_id' => Room::ensureDefaultId(),
    ]);

    expect($pengawas->can('viewAny', Laporan::class))->toBeFalse()
        ->and($pengawas->can('view', $laporan))->toBeFalse()
        ->and($pengawas->can('create', Laporan::class))->toBeFalse()
        ->and($pengawas->can('update', $laporan))->toBeFalse()
        ->and($pengawas->can('delete', $laporan))->toBeFalse();
});

test('pimpinan tanpa baris user_room_roles ditolak semua pintu CctvAnomalyReportPolicy (fail-closed)', function () {
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);
    $anomaly = CctvAnomalyReport::factory()->create([
        'cctv_id' => Cctv::factory()->create(['dapur_id' => $this->dapurA->id])->id,
        'room_id' => Room::ensureDefaultId(),
    ]);

    expect($pimpinan->can('viewAny', CctvAnomalyReport::class))->toBeFalse()
        ->and($pimpinan->can('view', $anomaly))->toBeFalse()
        ->and($pimpinan->can('create', CctvAnomalyReport::class))->toBeFalse()
        ->and($pimpinan->can('export', CctvAnomalyReport::class))->toBeFalse();
});

test('baris user_room_roles non-aktif tidak memberi izin laporan maupun cctv (fail-closed)', function () {
    $pengawas = User::factory()->pengawas()->create();
    UserRoomRole::query()->create([
        'user_id' => $pengawas->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'laporan',
        'role' => 'editor',
        'is_active' => false,
    ]);
    $laporan = Laporan::factory()->create([
        'dapur_id' => $this->dapurA->id,
        'created_by' => $pengawas->id,
        'room_id' => Room::ensureDefaultId(),
    ]);

    $pimpinan = User::factory()->create(['role' => 'pimpinan']);
    UserRoomRole::query()->create([
        'user_id' => $pimpinan->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'cctv',
        'role' => 'viewer',
        'is_active' => false,
    ]);
    $anomaly = CctvAnomalyReport::factory()->create([
        'cctv_id' => Cctv::factory()->create(['dapur_id' => $this->dapurA->id])->id,
        'room_id' => Room::ensureDefaultId(),
    ]);

    expect($pengawas->can('viewAny', Laporan::class))->toBeFalse()
        ->and($pengawas->can('view', $laporan))->toBeFalse()
        ->and($pengawas->can('create', Laporan::class))->toBeFalse()
        ->and($pimpinan->can('viewAny', CctvAnomalyReport::class))->toBeFalse()
        ->and($pimpinan->can('view', $anomaly))->toBeFalse()
        ->and($pimpinan->can('export', CctvAnomalyReport::class))->toBeFalse();
});

test('user dengan grant tapi tanpa active room tidak boleh apa pun (fail-closed)', function () {
    $pengawas = User::factory()->pengawas()->create();
    UserRoomRole::query()->create([
        'user_id' => $pengawas->id,
        'room_id' => Room::ensureDefaultId(),
        'module_id' => 'laporan',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);
    $pengawas->forceFill(['active_room_id' => null])->saveQuietly();

    expect($pengawas->can('viewAny', Laporan::class))->toBeFalse()
        ->and($pengawas->can('create', Laporan::class))->toBeFalse();
});

// ==================== hierarki role (laporan) ====================

test('hierarki role laporan: viewer hanya lihat, editor tulis, admin_unit hapus', function () {
    // viewer: lihat boleh, tulis & hapus tidak.
    $viewer = User::factory()->pengawas()->create();
    UserRoomRole::query()->create([
        'user_id' => $viewer->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'laporan',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $viewer->setActiveRoom($this->roomA->id);
    $milikViewer = Laporan::factory()->create([
        'dapur_id' => $this->dapurA->id,
        'created_by' => $viewer->id,
        'room_id' => $this->roomA->id,
    ]);

    expect($viewer->can('viewAny', Laporan::class))->toBeTrue()
        ->and($viewer->can('view', $milikViewer))->toBeTrue()
        ->and($viewer->can('create', Laporan::class))->toBeFalse()
        ->and($viewer->can('update', $milikViewer))->toBeFalse()
        ->and($viewer->can('delete', $milikViewer))->toBeFalse();

    // editor: tulis boleh, hapus belum.
    $editor = User::factory()->pengawas()->create();
    UserRoomRole::query()->create([
        'user_id' => $editor->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'laporan',
        'role' => 'editor',
        'is_active' => true,
    ]);
    $editor->setActiveRoom($this->roomA->id);
    $milikEditor = Laporan::factory()->create([
        'dapur_id' => $this->dapurA->id,
        'created_by' => $editor->id,
        'room_id' => $this->roomA->id,
    ]);

    expect($editor->can('viewAny', Laporan::class))->toBeTrue()
        ->and($editor->can('create', Laporan::class))->toBeTrue()
        ->and($editor->can('update', $milikEditor))->toBeTrue()
        ->and($editor->can('delete', $milikEditor))->toBeFalse();

    // admin_unit: hapus boleh.
    $adminUnit = User::factory()->pengawas()->create();
    UserRoomRole::query()->create([
        'user_id' => $adminUnit->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'laporan',
        'role' => 'admin_unit',
        'is_active' => true,
    ]);
    $adminUnit->setActiveRoom($this->roomA->id);
    $milikAdminUnit = Laporan::factory()->create([
        'dapur_id' => $this->dapurA->id,
        'created_by' => $adminUnit->id,
        'room_id' => $this->roomA->id,
    ]);

    expect($adminUnit->can('viewAny', Laporan::class))->toBeTrue()
        ->and($adminUnit->can('create', Laporan::class))->toBeTrue()
        ->and($adminUnit->can('delete', $milikAdminUnit))->toBeTrue();
});

test('baris user_room_roles superadmin bypass semua cek policy + tercatat audit', function () {
    $user = User::factory()->create(['role' => 'humas']);
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'laporan',
        'role' => 'superadmin',
        'is_active' => true,
    ]);
    UserRoomRole::query()->create([
        'user_id' => $user->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'cctv',
        'role' => 'superadmin',
        'is_active' => true,
    ]);
    $user->setActiveRoom($this->roomA->id);

    // Data room lain sekalipun lolos untuk superadmin.
    $laporanB = Laporan::factory()->create([
        'dapur_id' => $this->dapurB->id,
        'created_by' => User::factory()->pengawas()->create()->id,
        'room_id' => $this->roomB->id,
    ]);
    $anomalyB = CctvAnomalyReport::factory()->create([
        'cctv_id' => Cctv::factory()->create(['dapur_id' => $this->dapurB->id, 'room_id' => $this->roomB->id])->id,
        'room_id' => $this->roomB->id,
    ]);

    expect($user->can('viewAny', Laporan::class))->toBeTrue()
        ->and($user->can('view', $laporanB))->toBeTrue()
        ->and($user->can('create', Laporan::class))->toBeTrue()
        ->and($user->can('update', $laporanB))->toBeTrue()
        ->and($user->can('delete', $laporanB))->toBeTrue()
        ->and($user->can('viewAny', CctvAnomalyReport::class))->toBeTrue()
        ->and($user->can('view', $anomalyB))->toBeTrue()
        ->and($user->can('create', CctvAnomalyReport::class))->toBeTrue()
        ->and($user->can('export', CctvAnomalyReport::class))->toBeTrue();

    Log::shouldHaveReceived('info')
        ->withArgs(fn ($message) => $message === 'Policy bypass: superadmin melewati cek policy room-scoped')
        ->atLeast()->once();
});

// ==================== cross-room ====================

test('cross-room laporan: editor room A tidak bisa view/update laporan room B', function () {
    $pengawas = User::factory()->pengawas()->create();
    UserRoomRole::query()->create([
        'user_id' => $pengawas->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'laporan',
        'role' => 'editor',
        'is_active' => true,
    ]);
    $pengawas->setActiveRoom($this->roomA->id);

    // Milik sendiri, tapi beda room: room-scope yang menolak.
    $laporanB = Laporan::factory()->create([
        'dapur_id' => $this->dapurB->id,
        'created_by' => $pengawas->id,
        'room_id' => $this->roomB->id,
    ]);

    expect($pengawas->can('view', $laporanB))->toBeFalse()
        ->and($pengawas->can('update', $laporanB))->toBeFalse();
});

test('cross-room cctv anomaly: viewer room A ditolak lihat anomali room B, viewAny tetap true', function () {
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);
    UserRoomRole::query()->create([
        'user_id' => $pimpinan->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'cctv',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $pimpinan->setActiveRoom($this->roomA->id);

    $anomalyB = CctvAnomalyReport::factory()->create([
        'cctv_id' => Cctv::factory()->create(['dapur_id' => $this->dapurB->id, 'room_id' => $this->roomB->id])->id,
        'room_id' => $this->roomB->id,
    ]);

    expect($pimpinan->can('view', $anomalyB))->toBeFalse()
        ->and($pimpinan->can('viewAny', CctvAnomalyReport::class))->toBeTrue();
});

// ==================== same-room: tidak ada regresi perilaku lama ====================

test('same-room laporan: editor lihat laporan sendiri, tidak lihat laporan pengawas lain (aturan kepemilikan)', function () {
    $pengawas = User::factory()->pengawas()->create();
    UserRoomRole::query()->create([
        'user_id' => $pengawas->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'laporan',
        'role' => 'editor',
        'is_active' => true,
    ]);
    $pengawas->setActiveRoom($this->roomA->id);

    $pengawasLain = User::factory()->pengawas()->create();
    $milikSendiri = Laporan::factory()->create([
        'dapur_id' => $this->dapurA->id,
        'created_by' => $pengawas->id,
        'room_id' => $this->roomA->id,
    ]);
    $milikOrangLain = Laporan::factory()->create([
        'dapur_id' => $this->dapurA->id,
        'created_by' => $pengawasLain->id,
        'room_id' => $this->roomA->id,
    ]);

    expect($pengawas->can('view', $milikSendiri))->toBeTrue()
        ->and($pengawas->can('create', Laporan::class))->toBeTrue()
        ->and($pengawas->can('view', $milikOrangLain))->toBeFalse();
});

test('same-room laporan: pimpinan viewer tetap bisa lihat laporan roomnya, read-only dipertahankan', function () {
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);
    UserRoomRole::query()->create([
        'user_id' => $pimpinan->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'laporan',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $pimpinan->setActiveRoom($this->roomA->id);

    $laporanA = Laporan::factory()->create([
        'dapur_id' => $this->dapurA->id,
        'created_by' => User::factory()->pengawas()->create()->id,
        'room_id' => $this->roomA->id,
    ]);

    expect($pimpinan->can('view', $laporanA))->toBeTrue()
        ->and($pimpinan->can('create', Laporan::class))->toBeFalse();
});

// ==================== pintu tulis route (pengawas) ====================

test('POST pengawas.laporan.store: editor grant di room aktif -> laporan tersimpan', function () {
    $pengawas = User::factory()->pengawas()->create();
    $pengawas->dapurs()->attach($this->dapurA->id);
    UserRoomRole::query()->create([
        'user_id' => $pengawas->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'laporan',
        'role' => 'editor',
        'is_active' => true,
    ]);
    $pengawas->setActiveRoom($this->roomA->id);

    $photoBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    $this->actingAs($pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $this->dapurA->id,
            'catatan' => 'Kondisi dapur baik.',
            'selfie_photo' => $photoBase64,
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. A',
            'hasil' => [HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value],
        ])
        ->assertRedirect(route('pengawas.laporan.index'))
        ->assertSessionHas('status', 'Laporan berhasil dikirim.');

    expect(Laporan::query()->where('created_by', $pengawas->id)->count())->toBe(1);
});

test('POST pengawas.laporan.store: hanya viewer grant -> 403 (write door fail-closed)', function () {
    $pengawas = User::factory()->pengawas()->create();
    UserRoomRole::query()->create([
        'user_id' => $pengawas->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'laporan',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $pengawas->setActiveRoom($this->roomA->id);

    $this->actingAs($pengawas)
        ->withCookie('capacitor_app', '1')
        ->post(route('pengawas.laporan.store'), [
            'dapur_id' => $this->dapurA->id,
            'selfie_photo' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            'latitude' => -6.208800,
            'longitude' => 106.845600,
            'address' => 'Jl. A',
            'hasil' => [HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value, HasilIndikator::SesuaiStandar->value],
        ])
        ->assertForbidden();

    expect(Laporan::query()->where('created_by', $pengawas->id)->count())->toBe(0);
});

test('GET pengawas.inspeksi.create: editor grant -> 200, tanpa grant -> 403', function () {
    $pengawas = User::factory()->pengawas()->create();
    UserRoomRole::query()->create([
        'user_id' => $pengawas->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'laporan',
        'role' => 'editor',
        'is_active' => true,
    ]);
    $pengawas->setActiveRoom($this->roomA->id);

    $this->actingAs($pengawas)
        ->withCookie('capacitor_app', '1')
        ->get(route('pengawas.inspeksi.create'))
        ->assertOk();

    // Tanpa baris user_room_roles sama sekali: pintu create fail-closed.
    $tanpaGrant = User::factory()->pengawas()->create();

    $this->actingAs($tanpaGrant)
        ->withCookie('capacitor_app', '1')
        ->get(route('pengawas.inspeksi.create'))
        ->assertForbidden();
});

// ==================== route level cctv anomaly (pimpinan) ====================

test('GET pimpinan.cctv-anomalies.show: anomali room A tampil (200), anomali room B 404 lewat RoomScope', function () {
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);
    UserRoomRole::query()->create([
        'user_id' => $pimpinan->id,
        'room_id' => $this->roomA->id,
        'module_id' => 'cctv',
        'role' => 'viewer',
        'is_active' => true,
    ]);
    $pimpinan->setActiveRoom($this->roomA->id);

    $anomalyA = CctvAnomalyReport::factory()->create([
        'cctv_id' => Cctv::factory()->create(['dapur_id' => $this->dapurA->id, 'room_id' => $this->roomA->id])->id,
        'room_id' => $this->roomA->id,
    ]);
    $anomalyB = CctvAnomalyReport::factory()->create([
        'cctv_id' => Cctv::factory()->create(['dapur_id' => $this->dapurB->id, 'room_id' => $this->roomB->id])->id,
        'room_id' => $this->roomB->id,
    ]);

    $this->actingAs($pimpinan)
        ->get(route('pimpinan.cctv-anomalies.show', $anomalyA))
        ->assertOk();

    $this->actingAs($pimpinan)
        ->get(route('pimpinan.cctv-anomalies.show', $anomalyB))
        ->assertNotFound();
});
