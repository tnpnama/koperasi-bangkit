<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kategori untuk biaya operasional dan pemasukan lain (bisa ditambah di Konfigurasi Sistem)
        if (! Schema::hasTable('kategori_dana')) Schema::create('kategori_dana', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60);
            $table->enum('arah', ['masuk', 'keluar']);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unique(['nama', 'arah']);
        });

        // Biaya operasional dan pemasukan lain. Catatan yang salah dibatalkan (bukan dihapus).
        if (! Schema::hasTable('transaksi_dana')) Schema::create('transaksi_dana', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->enum('arah', ['masuk', 'keluar']);
            $table->foreignId('kategori_id')->nullable()->constrained('kategori_dana')->nullOnDelete();
            $table->string('kategori_nama', 60);
            $table->unsignedBigInteger('jumlah');
            $table->string('keterangan');
            $table->foreignId('dicatat_oleh_id')->nullable();
            $table->string('dicatat_oleh_nama');
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->string('dibatalkan_oleh_nama')->nullable();
            $table->string('alasan_batal')->nullable();
            $table->timestamps();
            $table->index(['tanggal', 'arah']);
        });

        // Hasil pengecekan uang di sistem dengan uang yang benar-benar ada
        if (! Schema::hasTable('cocok_kas')) Schema::create('cocok_kas', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->bigInteger('kas_sistem');
            $table->unsignedBigInteger('tunai')->default(0);
            $table->unsignedBigInteger('bank')->default(0);
            $table->bigInteger('selisih');
            $table->string('keterangan')->nullable();
            $table->foreignId('dicatat_oleh_id')->nullable();
            $table->string('dicatat_oleh_nama');
            $table->timestamps();
            $table->index('tanggal');
        });

        // Periode SHU: dari RAT sebelumnya sampai RAT berikutnya
        if (! Schema::hasTable('periode_shu')) Schema::create('periode_shu', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->date('mulai');                       // selalu tanggal 1
            $table->date('selesai')->nullable();         // akhir bulan, kosong selama masih berjalan
            $table->date('tanggal_rat')->nullable();
            $table->enum('status', ['berjalan', 'ditutup'])->default('berjalan');
            $table->decimal('persen_wajib', 5, 2)->nullable();   // disalin saat ditutup, supaya tidak berubah lagi
            $table->decimal('persen_jasa', 5, 2)->nullable();
            $table->decimal('persen_shr', 5, 2)->nullable();
            $table->timestamp('ditutup_pada')->nullable();
            $table->string('ditutup_oleh_nama')->nullable();
            $table->timestamps();
        });

        // Kolom baru di shu_tahunan (dicek satu per satu supaya aman dijalankan ulang)
        if (! Schema::hasColumn('shu_tahunan', 'periode_id')) {
            Schema::table('shu_tahunan', fn (Blueprint $t) => $t->foreignId('periode_id')->nullable()->after('id')->constrained('periode_shu'));
        }
        if (! Schema::hasColumn('shu_tahunan', 'status_bagi')) {
            Schema::table('shu_tahunan', function (Blueprint $t) {
                $t->enum('status_bagi', ['belum', 'dibagikan'])->default('belum');
                $t->date('tanggal_bagi')->nullable();
                $t->unsignedBigInteger('shr_dikembalikan')->default(0);
                $t->string('dibagikan_oleh_nama')->nullable();
            });
        }

        // Satu anggota satu hasil per periode (bukan per tahun). Indeks baru dibuat DULU, baru yang lama dibuang,
        // karena MySQL menolak membuang indeks yang masih dipakai foreign key user_id.
        if (! Schema::hasIndex('shu_tahunan', 'shu_tahunan_user_id_periode_id_unique')) {
            Schema::table('shu_tahunan', fn (Blueprint $t) => $t->unique(['user_id', 'periode_id']));
        }
        if (Schema::hasIndex('shu_tahunan', 'shu_tahunan_user_id_tahun_unique')) {
            Schema::table('shu_tahunan', fn (Blueprint $t) => $t->dropUnique('shu_tahunan_user_id_tahun_unique'));
        }

        // Riwayat perubahan Konfigurasi Sistem
        if (! Schema::hasTable('log_konfigurasi')) Schema::create('log_konfigurasi', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('nilai_lama')->nullable();
            $table->string('nilai_baru')->nullable();
            $table->string('alasan')->nullable();
            $table->string('diubah_oleh_nama');
            $table->timestamp('created_at')->nullable();
        });

        // Kategori awal
        $sekarang = now();
        $awal = [
            ['ATK dan fotokopi', 'keluar'], ['Konsumsi rapat atau RAT', 'keluar'],
            ['Honor atau insentif pengurus', 'keluar'], ['Lain-lain', 'keluar'],
            ['Biaya administrasi', 'masuk'], ['Bunga bank', 'masuk'],
            ['Bantuan atau hibah', 'masuk'], ['Lain-lain', 'masuk'],
        ];
        foreach (DB::table('kategori_dana')->exists() ? [] : $awal as [$nama, $arah]) {
            DB::table('kategori_dana')->insert(['nama' => $nama, 'arah' => $arah, 'aktif' => true, 'created_at' => $sekarang, 'updated_at' => $sekarang]);
        }

        // Hasil SHU lama (per tahun) dijadikan periode yang sudah ditutup. Kalau belum ada, periode berjalan dibuat saat dibuka pertama kali.
        $pp = config('koperasi.shu');
        $tahunLama = DB::table('periode_shu')->exists() ? [] : DB::table('shu_tahunan')->whereNull('periode_id')->distinct()->orderBy('tahun')->pluck('tahun');
        foreach ($tahunLama as $th) {
            $id = DB::table('periode_shu')->insertGetId([
                'nama' => 'SHU ' . $th, 'mulai' => "$th-01-01", 'selesai' => "$th-12-31", 'status' => 'ditutup',
                'persen_wajib' => $pp['wajib'], 'persen_jasa' => $pp['jasa'], 'persen_shr' => $pp['shr'],
                'ditutup_pada' => $sekarang, 'ditutup_oleh_nama' => 'Data lama', 'created_at' => $sekarang, 'updated_at' => $sekarang,
            ]);
            DB::table('shu_tahunan')->where('tahun', $th)->whereNull('periode_id')->update(['periode_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('log_konfigurasi');
        Schema::table('shu_tahunan', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'periode_id']);
        });
        Schema::table('shu_tahunan', function (Blueprint $table) {
            $table->unique(['user_id', 'tahun']);
            $table->dropConstrainedForeignId('periode_id');
            $table->dropColumn(['status_bagi', 'tanggal_bagi', 'shr_dikembalikan', 'dibagikan_oleh_nama']);
        });
        Schema::dropIfExists('periode_shu');
        Schema::dropIfExists('cocok_kas');
        Schema::dropIfExists('transaksi_dana');
        Schema::dropIfExists('kategori_dana');
    }
};