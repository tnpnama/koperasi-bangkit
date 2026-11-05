<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Template pesan WhatsApp yang bisa dibuat, diedit, dan dihapus oleh Admin
        Schema::create('template_wa', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60);
            $table->text('isi');
            $table->string('dibuat_oleh_nama');
            $table->string('diubah_oleh_nama')->nullable();
            $table->timestamps();
        });

        // Catatan setiap kali tombol "Kirim WhatsApp" dipakai
        Schema::create('log_pengingat_wa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('nama_anggota');
            $table->string('no_hp', 30);
            $table->string('template_nama', 60);
            $table->text('pesan');
            $table->foreignId('dikirim_oleh_id')->nullable();
            $table->string('dikirim_oleh_nama');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('created_at');
        });

        // Tiga template awal supaya halaman tidak kosong
        $sekarang = now();
        DB::table('template_wa')->insert([
            [
                'nama' => 'Pengingat sopan',
                'isi'  => "Assalamualaikum Bapak/Ibu {nama}.\nKami dari {koperasi} mengingatkan tagihan Bapak/Ibu bulan {bulan}:\n{rincian}\n\nMohon dapat diselesaikan. Jika sudah membayar, abaikan pesan ini. Terima kasih.",
                'dibuat_oleh_nama' => 'Sistem', 'created_at' => $sekarang, 'updated_at' => $sekarang,
            ],
            [
                'nama' => 'Singkat',
                'isi'  => 'Halo {nama}, tagihan koperasi bulan {bulan} sebesar {total}. Terima kasih.',
                'dibuat_oleh_nama' => 'Sistem', 'created_at' => $sekarang, 'updated_at' => $sekarang,
            ],
            [
                'nama' => 'Sudah terlambat',
                'isi'  => "Assalamualaikum Bapak/Ibu {nama}.\nTagihan Bapak/Ibu di {koperasi} sudah melewati jatuh tempo:\n{rincian}\n\nMohon segera diselesaikan agar denda tidak bertambah. Jika ada kendala, silakan hubungi pengurus koperasi. Terima kasih.",
                'dibuat_oleh_nama' => 'Sistem', 'created_at' => $sekarang, 'updated_at' => $sekarang,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('log_pengingat_wa');
        Schema::dropIfExists('template_wa');
    }
};