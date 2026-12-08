<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beritas', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('created_by')->nullable()->constrained('users');
            $table->string('judul');
            $table->text('konten')->nullable();
            $table->enum('status', ['draft', 'diterbitkan', 'arsip'])->default('draft');
            $table->string('updated_by')->nullable();
            $table->string('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['created_by', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beritas');
    }
};
