<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shu_tahunan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('nama_anggota');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedBigInteger('total_sim_wajib')->default(0);
            $table->unsignedBigInteger('total_jasa_pinjaman')->default(0);
            $table->unsignedBigInteger('total_shr')->default(0);
            $table->unsignedBigInteger('shu_diterima')->default(0);
            $table->string('dihitung_oleh');
            $table->timestamps();

            // Satu anggota hanya punya satu hasil SHU per tahun
            $table->unique(['user_id', 'tahun']);
            $table->index('tahun');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shu_tahunan');
    }
};