<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cctv_anomaly_reports', function (Blueprint $table) {
            if (Schema::hasColumn('cctv_anomaly_reports', 'severity')) {
                $table->dropColumn('severity');
            }
            if (Schema::hasColumn('cctv_anomaly_reports', 'status')) {
                $table->dropColumn('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cctv_anomaly_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('cctv_anomaly_reports', 'severity')) {
                $table->enum('severity', ['rendah', 'sedang', 'tinggi'])->default('sedang');
            }
            if (! Schema::hasColumn('cctv_anomaly_reports', 'status')) {
                $table->enum('status', ['baru', 'diproses', 'selesai'])->default('baru');
            }
        });
    }
};
