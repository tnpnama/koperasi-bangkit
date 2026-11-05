<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Template dan riwayat sekarang punya jenis: pengingat (yang lama), shu, ringkasan
        Schema::table('template_wa', function (Blueprint $table) {
            $table->string('jenis', 20)->default('pengingat')->after('nama');
            $table->index('jenis');
        });

        Schema::table('log_pengingat_wa', function (Blueprint $table) {
            $table->string('jenis', 20)->default('pengingat')->after('user_id');
        });

        $sekarang = now();
        $baru = [
            ['Slip SHU lengkap', 'shu', "Assalamualaikum Bapak/Ibu {nama}.\nBerikut rincian SHU Bapak/Ibu dari {koperasi} untuk tahun {tahun}:\n{rincian}\n\nSHU dibagikan bersamaan dengan SHR menjelang Lebaran. Terima kasih atas partisipasi Bapak/Ibu di koperasi."],
            ['Slip SHU singkat', 'shu', 'Halo {nama}, SHU Anda tahun {tahun} dari {koperasi} sebesar {shu}. Terima kasih.'],
            ['Ringkasan lengkap', 'ringkasan', "Assalamualaikum Bapak/Ibu {nama}.\nBerikut ringkasan simpanan dan pinjaman Bapak/Ibu di {koperasi} per {tanggal}:\n{rincian}\n\nTerima kasih."],
            ['Ringkasan singkat', 'ringkasan', 'Halo {nama}, per {tanggal} total simpanan Anda {simpanan} dan sisa pinjaman {sisa_pinjaman}. Terima kasih.'],
        ];

        foreach ($baru as [$nama, $jenis, $isi]) {
            DB::table('template_wa')->insert([
                'nama' => $nama, 'jenis' => $jenis, 'isi' => $isi, 'dibuat_oleh_nama' => 'Sistem',
                'created_at' => $sekarang, 'updated_at' => $sekarang,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('template_wa')->whereIn('jenis', ['shu', 'ringkasan'])->delete();

        Schema::table('template_wa', function (Blueprint $table) {
            $table->dropIndex(['jenis']);
            $table->dropColumn('jenis');
        });
        Schema::table('log_pengingat_wa', function (Blueprint $table) {
            $table->dropColumn('jenis');
        });
    }
};