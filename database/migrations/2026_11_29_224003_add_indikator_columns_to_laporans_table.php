<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporans', function (Blueprint $table) {
            $table->enum('kebersihan_sanitasi', ['diperiksa', 'temuan_sedang', 'temuan_kritis'])->nullable();
            $table->enum('penyimpanan_bahan', ['diperiksa', 'temuan_sedang', 'temuan_kritis'])->nullable();
            $table->enum('proses_pengolahan', ['diperiksa', 'temuan_sedang', 'temuan_kritis'])->nullable();
            $table->enum('distribusi_makanan', ['diperiksa', 'temuan_sedang', 'temuan_kritis'])->nullable();
            $table->enum('peralatan_fasilitas', ['diperiksa', 'temuan_sedang', 'temuan_kritis'])->nullable();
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
