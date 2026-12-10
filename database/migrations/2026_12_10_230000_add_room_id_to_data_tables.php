<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
    }
};
