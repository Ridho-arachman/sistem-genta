<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporans', function (Blueprint $table) {
            $table->enum('kebersihan_sanitasi', ['sesuai_standar', 'perlu_perbaikan', 'temuan_kritis'])->nullable();
            $table->enum('penyimpanan_bahan', ['sesuai_standar', 'perlu_perbaikan', 'temuan_kritis'])->nullable();
            $table->enum('proses_pengolahan', ['sesuai_standar', 'perlu_perbaikan', 'temuan_kritis'])->nullable();
            $table->enum('distribusi_makanan', ['sesuai_standar', 'perlu_perbaikan', 'temuan_kritis'])->nullable();
            $table->enum('peralatan_fasilitas', ['sesuai_standar', 'perlu_perbaikan', 'temuan_kritis'])->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('laporans', function (Blueprint $table) {
            $table->dropColumn([
                'kebersihan_sanitasi',
                'penyimpanan_bahan',
                'proses_pengolahan',
                'distribusi_makanan',
                'peralatan_fasilitas',
            ]);
        });
    }
};
