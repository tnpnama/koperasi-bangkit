<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_simpanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('nama_anggota');
            $table->enum('jenis', ['pokok', 'wajib', 'shr', 'sukarela']);
            $table->unsignedBigInteger('nominal');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->date('tanggal')->nullable();
            $table->enum('status', ['lunas', 'belum'])->default('lunas');
            $table->string('keterangan')->nullable();
            $table->foreignId('dicatat_oleh_id')->nullable();
            $table->string('dicatat_oleh_nama');
            $table->timestamps();

            $table->index(['tahun', 'bulan']);
            $table->index(['user_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_simpanan');
    }
};