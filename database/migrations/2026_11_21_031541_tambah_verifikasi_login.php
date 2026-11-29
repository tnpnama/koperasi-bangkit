<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Email tempat kode verifikasi login dikirim. Boleh kosong: akun tanpa email login tanpa kode.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->after('no_hp');
        });

        // Kode 6 angka yang sedang berlaku. Yang disimpan hanya sidik jarinya, bukan kodenya.
        Schema::create('kode_login', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('kode_hash', 64);
            $table->timestamp('kedaluwarsa_pada');
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->timestamp('created_at')->nullable();
        });

        // Perangkat yang dipilih "ingat perangkat ini 30 hari"
        Schema::create('perangkat_tepercaya', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('kedaluwarsa_pada');
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perangkat_tepercaya');
        Schema::dropIfExists('kode_login');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email');
        });
    }
};