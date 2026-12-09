<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("UPDATE users SET role = 'pimpinan' WHERE role = 'manajerial'");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'pengawas', 'pimpinan', 'kepala_dapur'))");

            return;
        }

        DB::table('users')->where('role', 'manajerial')->update(['role' => 'pimpinan']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("UPDATE users SET role = 'manajerial' WHERE role = 'pimpinan'");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'pengawas', 'manajerial', 'kepala_dapur'))");

            return;
        }

        DB::table('users')->where('role', 'pimpinan')->update(['role' => 'manajerial']);
    }
};
