<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_pinjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('nama_anggota');
            $table->string('jenis', 20);
            $table->unsignedBigInteger('nominal');
            $table->unsignedTinyInteger('tenor');
            $table->unsignedBigInteger('jasa_total');
            $table->unsignedBigInteger('total_bayar');
            $table->unsignedBigInteger('cicilan_per_bulan')->nullable();
            $table->string('status', 30)->default('menunggu_review');
            $table->unsignedInteger('nomor_antrean')->nullable();
            $table->string('keterangan')->nullable();

            $table->text('catatan_admin')->nullable();
            $table->foreignId('diproses_admin_id')->nullable();
            $table->string('diproses_admin_nama')->nullable();
            $table->timestamp('diproses_admin_pada')->nullable();

            $table->text('catatan_superadmin')->nullable();
            $table->foreignId('diproses_superadmin_id')->nullable();
            $table->string('diproses_superadmin_nama')->nullable();
            $table->timestamp('diproses_superadmin_pada')->nullable();

            $table->timestamps();

            $table->index(['status', 'jenis']);
            $table->index(['user_id', 'jenis']);
        });

        Schema::create('pengajuan_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_pinjaman')->cascadeOnDelete();
            $table->string('aksi');
            $table->text('keterangan')->nullable();
            $table->foreignId('oleh_id')->nullable();
            $table->string('oleh_nama');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_log');
        Schema::dropIfExists('pengajuan_pinjaman');
    }
};