<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dapurs', function (Blueprint $table) {
            $table->foreignUlid('mitra_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('status_verifikasi', 30)->nullable()->after('mitra_id');
        });

        // Role `mitra` adalah peran divisi yang bisa login via web; tambahkan ke
        // check constraint PostgreSQL agar INSERT/UPDATE role 'mitra' tidak ditolak.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'pengawas', 'pimpinan', 'kepala_dapur', 'mitra'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'pengawas', 'pimpinan', 'kepala_dapur'))");
        }

        Schema::table('dapurs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mitra_id');
            $table->dropColumn('status_verifikasi');
        });
    }
};
