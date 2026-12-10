<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Berita
        Schema::table('beritas', function (Blueprint $table) {
            $table->foreignUlid('room_id')->nullable()->after('author_id')->constrained('rooms')->nullOnDelete();
            $table->index('room_id');
        });

        // Pegawai
        Schema::table('pegawais', function (Blueprint $table) {
            $table->foreignUlid('room_id')->nullable()->after('id')->constrained('rooms')->nullOnDelete();
            $table->index('room_id');
        });

        // Dapur
        Schema::table('dapurs', function (Blueprint $table) {
            $table->foreignUlid('room_id')->nullable()->after('id')->constrained('rooms')->nullOnDelete();
            $table->index('room_id');
        });

        // Unit Organisasi
        Schema::table('unit_organisasi', function (Blueprint $table) {
            $table->foreignUlid('room_id')->nullable()->after('id')->constrained('rooms')->nullOnDelete();
            $table->index('room_id');
        });

        // Laporan
        Schema::table('laporans', function (Blueprint $table) {
            $table->foreignUlid('room_id')->nullable()->after('id')->constrained('rooms')->nullOnDelete();
            $table->index('room_id');
        });

        // CCTV
        Schema::table('cctvs', function (Blueprint $table) {
            $table->foreignUlid('room_id')->nullable()->after('id')->constrained('rooms')->nullOnDelete();
            $table->index('room_id');
        });

        // CCTV Anomaly Report
        Schema::table('cctv_anomaly_reports', function (Blueprint $table) {
            $table->foreignUlid('room_id')->nullable()->after('id')->constrained('rooms')->nullOnDelete();
            $table->index('room_id');
        });

        // Program Pembinaan
        Schema::table('program_pembinaan', function (Blueprint $table) {
            $table->foreignUlid('room_id')->nullable()->after('id')->constrained('rooms')->nullOnDelete();
            $table->index('room_id');
        });

        // Pegawai Dapur (pivot, might not need room_id if accessed via dapur/pegawai)
        Schema::table('pegawai_dapur', function (Blueprint $table) {
            $table->foreignUlid('room_id')->nullable()->after('id')->constrained('rooms')->nullOnDelete();
            $table->index('room_id');
        });

        // Menambah kolom room_id membuat Laravel MEMBANGUN ULANG tabel di SQLite,
        // dan membangun ulang tabel membuang semua trigger di tabel itu — termasuk
        // trigger batas 8 CCTV per dapur (migrasi 2026_11_29_213230). Trigger itu
        // wajib ada kembali, kalau tidak batas 8 kamera per dapur tidak ditegakkan.
        $this->recreateCctvLimitTriggers();
    }

    /**
     * Buat kembali trigger batas 8 CCTV per dapur (idempotent) setelah tabel
     * cctvs dibangun ulang. Mirror dari migrasi 2026_11_29_213230.
     */
    protected function recreateCctvLimitTriggers(): void
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['pgsql', 'postgres'], true)) {
            DB::statement("
                CREATE OR REPLACE FUNCTION check_max_cctv_per_dapur()
                RETURNS trigger AS \$\$
                DECLARE
                    total INTEGER;
                BEGIN
                    PERFORM pg_advisory_xact_lock(hashtext('dapur' || NEW.dapur_id));

                    SELECT COUNT(*) INTO total
                    FROM cctvs
                    WHERE dapur_id = NEW.dapur_id
                      AND deleted_at IS NULL
                      AND id IS NOT DISTINCT FROM NEW.id;

                    IF total >= 8 THEN
                        RAISE EXCEPTION 'Maksimal 8 kamera CCTV per dapur.';
                    END IF;

                    RETURN NEW;
                END;
                \$\$ LANGUAGE plpgsql;
            ");

            DB::statement('DROP TRIGGER IF EXISTS cctv_max_per_dapur_trigger ON cctvs;');

            DB::statement('
                CREATE TRIGGER cctv_max_per_dapur_trigger
                BEFORE INSERT OR UPDATE OF dapur_id ON cctvs
                FOR EACH ROW EXECUTE FUNCTION check_max_cctv_per_dapur();
            ');

            return;
        }

        if ($driver !== 'sqlite') {
            return;
        }

        DB::statement('DROP TRIGGER IF EXISTS cctv_max_per_dapur_insert;');
        DB::statement('DROP TRIGGER IF EXISTS cctv_max_per_dapur_update;');

        DB::statement("
            CREATE TRIGGER cctv_max_per_dapur_insert
            BEFORE INSERT ON cctvs
            FOR EACH ROW
            WHEN (
                SELECT COUNT(*) FROM cctvs
                WHERE dapur_id = NEW.dapur_id
                  AND deleted_at IS NULL
                  AND (id != NEW.id OR NEW.id IS NULL)
            ) >= 8
            BEGIN
                SELECT RAISE(ABORT, 'Maksimal 8 kamera CCTV per dapur.');
            END;
        ");

        DB::statement("
            CREATE TRIGGER cctv_max_per_dapur_update
            BEFORE UPDATE OF dapur_id ON cctvs
            FOR EACH ROW
            WHEN (
                SELECT COUNT(*) FROM cctvs
                WHERE dapur_id = NEW.dapur_id
                  AND deleted_at IS NULL
                  AND (id != NEW.id OR NEW.id IS NULL)
            ) >= 8
            BEGIN
                SELECT RAISE(ABORT, 'Maksimal 8 kamera CCTV per dapur.');
            END;
        ");
    }

    public function down(): void
    {
        $tables = ['beritas', 'pegawais', 'dapurs', 'unit_organisasi', 'laporans', 'cctvs', 'cctv_anomaly_reports', 'program_pembinaan', 'pegawai_dapur'];

        foreach ($tables as $table) {
            if (Schema::hasColumn($table, 'room_id')) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropForeign(['room_id']);
                    $table->dropIndex(['room_id']);
                    $table->dropColumn('room_id');
                });
            }
        }

        // Membuang kolom juga membangun ulang tabel → trigger ikut hilang lagi.
        $this->recreateCctvLimitTriggers();
    }
};
