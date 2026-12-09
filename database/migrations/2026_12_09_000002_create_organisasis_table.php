<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organisasis', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('author_id')->nullable()->constrained('users');
            $table->string('nama');
            $table->string('singkatan')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('updated_by')->nullable();
            $table->timestamps();
            $table->index('author_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organisasis');
    }
};
