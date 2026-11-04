<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'anggota')
            ->where('jabatan', 'Bendahara')->update(['jabatan' => 'Bendahara 1']);

        // Jabatan lain yang tidak ada di daftar (misal "Guru") menjadi "Anggota"
        DB::table('users')->where('role', 'anggota')
            ->whereNotIn('jabatan', config('koperasi.jabatan'))
            ->update(['jabatan' => 'Anggota']);
    }

    public function down(): void
    {
        //
    }
};