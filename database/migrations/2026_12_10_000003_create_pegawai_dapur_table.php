<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai_dapur', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('pegawai_id')->constrained('pegawais');
            $table->foreignUlid('dapur_id')->constrained('dapurs');
            $table->timestamps();
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();

            $table->unique(['pegawai_id', 'dapur_id'], 'pegawai_dapur_unique');
            $table->index('dapur_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai_dapur');
    }
};
