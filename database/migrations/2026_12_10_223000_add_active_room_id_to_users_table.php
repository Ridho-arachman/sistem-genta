<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignUlid('active_room_id')->nullable()->after('kabupaten_kota')->constrained('rooms')->nullOnDelete();
            $table->index('active_room_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['active_room_id']);
            $table->dropIndex(['active_room_id']);
            $table->dropColumn('active_room_id');
        });
    }
};
