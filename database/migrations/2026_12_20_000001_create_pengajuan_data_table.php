<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengajuan perubahan data akun (nama, NIP, No. HP, email) dari pemilik akun.
        // data_lama dan data_baru hanya berisi kolom yang berubah.
        Schema::create('pengajuan_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->json('data_lama');
            $table->json('data_baru');
            $table->string('alasan')->nullable();
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'dibatalkan'])->default('menunggu');
            $table->foreignId('diputuskan_oleh_id')->nullable();
            $table->string('diputuskan_oleh_nama')->nullable();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->string('alasan_tolak')->nullable();
            $table->timestamps();

            $table->index(['status', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_data');
    }
};
