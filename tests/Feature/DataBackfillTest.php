<?php

use App\Models\Berita;
use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\Pegawai;
use App\Models\PegawaiDapur;
use App\Models\ProgramPembinaan;
use App\Models\Room;
use App\Models\UnitOrganisasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Jalankan migration backfill (issue #88) terhadap DB tes saat ini. Migration
 * sudah jalan sekali lewat RefreshDatabase (DB masih kosong -> no-op), jadi
 * dipanggil manual untuk menguji backfill-nya sendiri. Idempoten.
 */
function runBackfillMigration(): void
{
    (require database_path('migrations/2026_12_12_023047_backfill_room_id_to_default_room.php'))->up();
}

/**
 * Tabel room-scoped + closure pembuat baris warisan (sudah ber-room_id lama).
 *
 * @return array<string, callable(): void>
 */
function legacyTableFactories(Room $room): array
{
    return [
        'beritas' => fn () => Berita::factory()->count(2)->create(['room_id' => $room->id]),
        'pegawais' => fn () => Pegawai::factory()->count(2)->create(['room_id' => $room->id]),
        'dapurs' => fn () => Dapur::factory()->count(2)->create(['room_id' => $room->id]),
        'unit_organisasi' => fn () => UnitOrganisasi::factory()->count(2)->create(['room_id' => $room->id]),
        'laporans' => fn () => Laporan::factory()->count(2)->create(['room_id' => $room->id]),
        'cctvs' => fn () => Cctv::factory()->count(2)->create(['room_id' => $room->id]),
        'cctv_anomaly_reports' => fn () => CctvAnomalyReport::factory()->count(2)->create(['room_id' => $room->id]),
        'program_pembinaan' => fn () => ProgramPembinaan::factory()->count(2)->create(['room_id' => $room->id]),
        'pegawai_dapur' => fn () => PegawaiDapur::factory()->count(2)->create(['room_id' => $room->id]),
    ];
}

/**
 * Hitungan per tabel room-scoped + user (total dan baris ber-NULL).
 *
 * @param  array<int, string>  $tables
 * @return array<string, array<string, int>>
 */
function snapshotBackfillCounts(array $tables): array
{
    $counts = [];

    foreach ($tables as $table) {
        $counts[$table] = [
            'total' => DB::table($table)->count(),
            'null_room' => DB::table($table)->whereNull('room_id')->count(),
        ];
    }

    $counts['users'] = [
        'total' => DB::table('users')->count(),
        'null_active_room' => DB::table('users')->whereNull('active_room_id')->count(),
    ];

    return $counts;
}

beforeEach(function () {
    // Room lama: baris yang sudah punya room_id tidak boleh disentuh backfill.
    $this->roomLama = Room::factory()->create(['kode' => 'room-lama', 'is_active' => true]);

    $this->tables = array_keys(legacyTableFactories($this->roomLama));

    foreach (legacyTableFactories($this->roomLama) as $table => $createRows) {
        $createRows();

        // Sisakan satu baris per tabel ber-room_id NULL (baris warisan pra-room).
        $legacyId = DB::table($table)->where('room_id', $this->roomLama->id)->value('id');
        DB::table($table)->where('id', $legacyId)->update(['room_id' => null]);
    }

    // User yang sudah punya active room (tidak boleh diubah).
    User::factory()->create(['role' => 'humas']);
    // User warisan: active_room_id NULL (harus diarahkan ke unit-mbg).
    User::factory()->create(['role' => 'sdm'])->forceFill(['active_room_id' => null])->saveQuietly();
});

// ==================== (a) + (b) room_id & active_room_id terisi ====================

test('backfill mengisi room_id NULL ke room default unit-mbg', function () {
    $before = snapshotBackfillCounts($this->tables);

    runBackfillMigration();

    $room = Room::query()->where('kode', 'unit-mbg')->firstOrFail();

    foreach ($this->tables as $table) {
        // Tidak ada baris NULL lagi, dan yang tadinya NULL kini milik unit-mbg.
        expect(DB::table($table)->whereNull('room_id')->count())->toBe(0)
            ->and(DB::table($table)->where('room_id', $room->id)->count())->toBe($before[$table]['null_room'])
            // Baris yang sudah ber-room lama tetap utuh.
            ->and(DB::table($table)->where('room_id', $this->roomLama->id)->count())->toBe($before[$table]['total'] - $before[$table]['null_room']);
    }

    // (e) Tidak ada baris hilang: total per tabel identik sebelum/sesudah.
    foreach ($this->tables as $table) {
        expect(DB::table($table)->count())->toBe($before[$table]['total']);
    }
});

test('backfill mengisi active_room_id user NULL ke room default unit-mbg', function () {
    $before = snapshotBackfillCounts($this->tables);

    runBackfillMigration();

    $room = Room::query()->where('kode', 'unit-mbg')->firstOrFail();

    expect(DB::table('users')->whereNull('active_room_id')->count())->toBe(0)
        ->and(DB::table('users')->where('active_room_id', $room->id)->count())->toBe($before['users']['null_active_room'])
        ->and(DB::table('users')->where('active_room_id', $this->roomLama->id)->count())->toBe($before['users']['total'] - $before['users']['null_active_room'])
        // (e) Tidak ada user hilang.
        ->and(DB::table('users')->count())->toBe($before['users']['total']);
});

// ==================== (c) idempoten ====================

test('backfill idempoten: menjalankan dua kali tidak mengubah data', function () {
    runBackfillMigration();

    $afterFirst = snapshotBackfillCounts($this->tables);
    $roomsAfterFirst = Room::count();
    $roomIdsAfterFirst = DB::table('rooms')->orderBy('id')->pluck('kode', 'id')->all();

    $rowsAfterFirst = [];
    foreach ($this->tables as $table) {
        $rowsAfterFirst[$table] = DB::table($table)->orderBy('id')->get()->map(fn ($row) => [$row->id, $row->room_id])->all();
    }
    $usersAfterFirst = DB::table('users')->orderBy('id')->get()->map(fn ($row) => [$row->id, $row->active_room_id])->all();

    runBackfillMigration();

    expect(snapshotBackfillCounts($this->tables))->toBe($afterFirst)
        ->and(Room::count())->toBe($roomsAfterFirst)
        ->and(DB::table('rooms')->orderBy('id')->pluck('kode', 'id')->all())->toBe($roomIdsAfterFirst);

    foreach ($this->tables as $table) {
        expect(DB::table($table)->orderBy('id')->get()->map(fn ($row) => [$row->id, $row->room_id])->all())
            ->toBe($rowsAfterFirst[$table]);
    }

    expect(DB::table('users')->orderBy('id')->get()->map(fn ($row) => [$row->id, $row->active_room_id])->all())
        ->toBe($usersAfterFirst);
});

// ==================== (d) room dibuat otomatis ====================

test('room unit-mbg dibuat otomatis ketika belum ada room', function () {
    // Buang semua room: simulasi database sebelum room ada sama sekali.
    DB::table('users')->update(['active_room_id' => null]);

    foreach ($this->tables as $table) {
        DB::table($table)->update(['room_id' => null]);
    }

    DB::table('rooms')->delete();

    expect(Room::count())->toBe(0);

    runBackfillMigration();

    $room = Room::query()->where('kode', 'unit-mbg')->firstOrFail();

    expect($room->nama)->toBe('Unit MBG Banten')
        ->and($room->tipe)->toBe('unit_usaha')
        ->and($room->is_active)->toBeTrue();

    foreach ($this->tables as $table) {
        expect(DB::table($table)->whereNull('room_id')->count())->toBe(0)
            ->and(DB::table($table)->where('room_id', $room->id)->count())->toBeGreaterThan(0);
    }

    expect(DB::table('users')->whereNull('active_room_id')->count())->toBe(0)
        ->and(DB::table('users')->where('active_room_id', $room->id)->count())->toBeGreaterThan(0);
});
