<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pinjaman yang sudah dicairkan
        Schema::create('pinjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->unique()->constrained('pengajuan_pinjaman');
            $table->foreignId('user_id')->constrained('users');
            $table->string('nama_anggota');
            $table->string('jenis', 20);
            $table->unsignedBigInteger('nominal');
            $table->unsignedTinyInteger('tenor');
            $table->unsignedBigInteger('jasa_total');
            $table->unsignedBigInteger('total_bayar');
            $table->unsignedBigInteger('cicilan_per_bulan')->nullable();
            $table->date('tanggal_cair');
            $table->string('metode_cair', 20);
            $table->string('status', 20)->default('aktif');
            $table->date('tanggal_lunas')->nullable();
            $table->string('catatan')->nullable();
            $table->foreignId('dicairkan_oleh_id')->nullable();
            $table->string('dicairkan_oleh_nama');
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('status');
        });

        // Jadwal tagihan. Bulanan: satu baris per bulan. Sebrakan: satu baris saja.
        Schema::create('cicilan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pinjaman_id')->constrained('pinjaman')->cascadeOnDelete();
            $table->unsignedTinyInteger('ke');
            $table->date('jatuh_tempo');
            $table->unsignedBigInteger('jumlah');
            $table->unsignedBigInteger('pokok_bagian');
            $table->unsignedBigInteger('dibayar')->default(0);
            $table->unsignedBigInteger('denda')->default(0);
            $table->unsignedBigInteger('denda_dibayar')->default(0);
            $table->unsignedSmallInteger('bulan_denda')->default(0);
            $table->date('tanggal_lunas')->nullable();
            $table->timestamps();

            $table->unique(['pinjaman_id', 'ke']);
            $table->index('jatuh_tempo');
        });

        // Setiap uang pembayaran yang masuk
        Schema::create('pembayaran_pinjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pinjaman_id')->constrained('pinjaman');
            $table->foreignId('user_id')->constrained('users');
            $table->string('nama_anggota');
            $table->date('tanggal');
            $table->unsignedBigInteger('jumlah');
            $table->unsignedBigInteger('untuk_denda')->default(0);
            $table->unsignedBigInteger('untuk_tagihan')->default(0);
            $table->string('sumber', 20)->default('potong_gaji');
            $table->string('keterangan')->nullable();
            $table->foreignId('dicatat_oleh_id')->nullable();
            $table->string('dicatat_oleh_nama');
            $table->timestamps();

            $table->index(['pinjaman_id', 'tanggal']);
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_pinjaman');
        Schema::dropIfExists('cicilan');
        Schema::dropIfExists('pinjaman');
    }
};