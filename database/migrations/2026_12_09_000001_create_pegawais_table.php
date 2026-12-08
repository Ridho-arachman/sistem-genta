<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawais', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->nullable()->constrained('users');
            $table->string('nama');
            $table->string('nip')->unique()->nullable();
            $table->string('jabatan')->nullable();
            $table->string('unit')->nullable();
            $table->enum('status_kepegawaian', ['pns', 'pppk', 'kontrak', 'lainnya'])->nullable();
            $table->string('email')->nullable();
            $table->string('telepon')->nullable();
            $table->date('tanggal_masuk')->nullable();
            $table->string('foto')->nullable();
            $table->string('updated_by')->nullable();
            $table->string('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('user_id');
            $table->index('nip');
            $table->index('status_kepegawaian');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawais');
    }
};
