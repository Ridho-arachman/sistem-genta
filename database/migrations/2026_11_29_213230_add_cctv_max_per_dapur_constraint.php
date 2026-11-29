<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['pgsql', 'postgres'])) {
            DB::statement("
                CREATE OR REPLACE FUNCTION check_max_cctv_per_dapur()
                RETURNS trigger AS $$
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
                $$ LANGUAGE plpgsql;

                DROP TRIGGER IF EXISTS cctv_max_per_dapur_trigger ON cctvs;
                CREATE TRIGGER cctv_max_per_dapur_trigger
                BEFORE INSERT OR UPDATE OF dapur_id ON cctvs
                FOR EACH ROW EXECUTE FUNCTION check_max_cctv_per_dapur();
            ");
        } elseif ($driver === 'sqlite') {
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

                CREATE TRIGGER cctv_max_per_dapur_update
                BEFORE UPDATE OF dapur_id ON cctvs
                FOR EACH ROW
                WHEN (
                    SELECT COUNT(*) FROM cctvs
                    WHERE dapur_id = NEW.dapur_id
                      AND deleted_at IS NULL
                      AND id != NEW.id
                ) >= 8
                BEGIN
                    SELECT RAISE(ABORT, 'Maksimal 8 kamera CCTV per dapur.');
                END;
            ");
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['pgsql', 'postgres'])) {
            DB::statement('DROP TRIGGER IF EXISTS cctv_max_per_dapur_trigger ON cctvs');
            DB::statement('DROP FUNCTION IF EXISTS check_max_cctv_per_dapur()');
        } elseif ($driver === 'sqlite') {
            DB::statement('DROP TRIGGER IF EXISTS cctv_max_per_dapur_insert');
            DB::statement('DROP TRIGGER IF EXISTS cctv_max_per_dapur_update');
        }
    }
};
