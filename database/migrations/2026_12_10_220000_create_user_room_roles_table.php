<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_room_roles', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignUlid('room_id')->constrained('rooms')->onDelete('cascade');
            $table->string('module_id'); // kode modul: humas, keuangan, gudang, dapur, laporan, dll
            $table->enum('role', ['viewer', 'editor', 'admin_unit', 'superadmin'])->default('viewer');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'room_id', 'module_id'], 'user_room_roles_unique');
            $table->index('user_id');
            $table->index('room_id');
            $table->index('module_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_room_roles');
    }
};
