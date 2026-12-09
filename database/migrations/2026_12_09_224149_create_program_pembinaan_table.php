<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_pembinaan', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('nama');
            $table->foreignUlid('unit_id')->constrained('unit_organisasi');
            $table->string('pembina')->comment('teks / pegawai_id bila modul SDM sudah ada');
            $table->date('periode_mulai');
            $table->date('periode_selesai');
            $table->text('deskripsi')->nullable();
            $table->string('status')->default('draft')->comment('draft|berjalan|selesai');
            $table->integer('target_sasaran')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_pembinaan');
    }
};
