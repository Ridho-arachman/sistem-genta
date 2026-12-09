<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_organisasi', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('nama');
            $table->string('tipe')->comment('pembina|pelaksana|pendukung');
            $table->ulid('parent_id')->nullable();
            $table->integer('urutan')->default(0);
            $table->text('keterangan')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::table('unit_organisasi', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('unit_organisasi')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_organisasi');
    }
};
