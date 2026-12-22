<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('riwayat_cetak')) {
            return;
        }

        // Catatan setiap kali laporan atau surat dicetak / diunduh
        Schema::create('riwayat_cetak', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('dicetak_oleh_nama');
            $table->string('jenis', 30);          // neraca, buku-kas, simpanan, piutang, shu, surat-perjanjian, surat-piutang
            $table->string('judul');
            $table->string('periode')->nullable();
            $table->string('format', 10);         // cetak | xlsx
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_cetak');
    }
};
