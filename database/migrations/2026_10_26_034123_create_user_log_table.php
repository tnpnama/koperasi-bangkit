<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama_saat_itu');
            $table->string('aksi');
            $table->text('keterangan')->nullable();
            $table->foreignId('dilakukan_oleh_id')->nullable();
            $table->string('dilakukan_oleh_nama');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_log');
    }
};