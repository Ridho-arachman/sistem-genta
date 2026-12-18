<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Entri kerusakan otomatis (issue #152 tahap 3): laporan anomali CCTV bisa
     * dibuat sistem (kamera terkonfirmasi offline) tanpa admin, dan otomatis
     * ditandai selesai (resolved_at) saat kamera pulih. Daftar entri =
     * checklist perbaikan tim hardware.
     */
    public function up(): void
    {
        Schema::table('cctv_anomaly_reports', function (Blueprint $table) {
            $table->boolean('auto_detected')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->ulid('admin_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Entri otomatis (admin_id null) harus dibuang dulu agar kolom bisa
        // kembali NOT NULL.
        DB::table('cctv_anomaly_reports')->where('auto_detected', true)->delete();

        Schema::table('cctv_anomaly_reports', function (Blueprint $table) {
            $table->ulid('admin_id')->nullable(false)->change();
            $table->dropColumn(['auto_detected', 'resolved_at']);
        });
    }
};
