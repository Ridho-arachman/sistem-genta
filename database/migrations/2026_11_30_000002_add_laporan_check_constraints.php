<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE laporans ADD CONSTRAINT laporans_address_max CHECK (length(address) <= 500);');
        DB::statement('ALTER TABLE laporans ADD CONSTRAINT laporans_catatan_max CHECK (catatan IS NULL OR length(catatan) <= 2000);');
        DB::statement('ALTER TABLE laporans ADD CONSTRAINT laporans_selfie_photo_not_empty CHECK (length(selfie_photo) > 0);');
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if ($driver !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE laporans DROP CONSTRAINT IF EXISTS laporans_address_max;');
        DB::statement('ALTER TABLE laporans DROP CONSTRAINT IF EXISTS laporans_catatan_max;');
        DB::statement('ALTER TABLE laporans DROP CONSTRAINT IF EXISTS laporans_selfie_photo_not_empty;');
    }
};
