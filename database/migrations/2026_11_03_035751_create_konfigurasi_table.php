<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengaturan sistem yang diubah SuperAdmin. Satu baris = satu pengaturan.
        // Pengaturan yang belum pernah diubah tidak punya baris di sini,
        // dan sistem memakai angka bawaan dari folder config.
        Schema::create('konfigurasi', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 50)->unique();
            $table->string('nilai');
            $table->string('diubah_oleh_nama')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konfigurasi');
    }
};