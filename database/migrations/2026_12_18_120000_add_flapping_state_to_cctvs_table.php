<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * State machine flapping status kamera (issue #153 tahap 2): strike
     * kegagalan/pemulihan berurutan + waktu transisi status terakhir.
     */
    public function up(): void
    {
        Schema::table('cctvs', function (Blueprint $table) {
            $table->unsignedTinyInteger('failure_strikes')->default(0);
            $table->unsignedTinyInteger('recovery_strikes')->default(0);
            $table->timestamp('status_changed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cctvs', function (Blueprint $table) {
            $table->dropColumn(['failure_strikes', 'recovery_strikes', 'status_changed_at']);
        });
    }
};
