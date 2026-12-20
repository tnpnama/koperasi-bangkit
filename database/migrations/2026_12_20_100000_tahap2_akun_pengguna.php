<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Penanda "wajib ganti password saat login pertama" (password awal atau hasil reset)
        if (! Schema::hasColumn('users', 'harus_ganti_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('harus_ganti_password')->default(false)->after('password');
            });
        }

        // 2. Jabatan hanya untuk Admin. Anggota biasa jabatannya "Anggota", akun SuperAdmin "Administrator Sistem".
        DB::table('users')->where('role', 'superadmin')->update(['jabatan' => 'Administrator Sistem']);
        DB::table('users')->where('role', 'anggota')->where('is_admin', false)->where('jabatan', '!=', 'Anggota')
            ->update(['jabatan' => 'Anggota']);

        // 3. Password tidak lagi bisa dilihat siapa pun: salinan lama dikosongkan lalu kolomnya dihapus
        if (Schema::hasColumn('users', 'password_terlihat')) {
            DB::table('users')->update(['password_terlihat' => null]);
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('password_terlihat');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'password_terlihat')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('password_terlihat')->nullable();
            });
        }

        if (Schema::hasColumn('users', 'harus_ganti_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('harus_ganti_password');
            });
        }
    }
};
