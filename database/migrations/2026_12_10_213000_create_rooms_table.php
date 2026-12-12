<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('kode')->unique(); // contoh: unit-mbg, unit-pertanian, cabang-serang
            $table->string('nama');
            $table->enum('tipe', ['unit_usaha', 'cabang', 'departemen'])->default('unit_usaha');
            // tanpa ->constrained(): FK inline jalan sebelum PK ada -> SQLSTATE 42830 di Postgres, ditambah di blok Schema::table bawah
            $table->foreignUlid('parent_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
            $table->string('created_by')->nullable();
            $table->string('updated_by')->nullable();
            $table->string('deleted_by')->nullable();

            $table->index('parent_id');
            $table->index('is_active');
            $table->index('kode');
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('rooms')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('deleted_by')->references('id')->on('users')->nullOnDelete();
        });

        // check ("tipe" in (...)) sudah dibuat inline oleh grammar enum Laravel — ALTER eksplisit bentrok 42710
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
