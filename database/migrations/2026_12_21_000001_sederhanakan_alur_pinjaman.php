<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_pinjaman', function (Blueprint $table) {
            $table->string('alasan_prioritas')->nullable();
        });

        // Status lama "Disetujui Admin/SuperAdmin" (belum cair) dipindahkan ke antrean
        $nomor = (int) DB::table('pengajuan_pinjaman')->max('nomor_antrean');
        $lama = DB::table('pengajuan_pinjaman')
            ->whereIn('status', ['disetujui_superadmin', 'disetujui_admin'])
            ->orderByDesc('status')->orderBy('diproses_admin_pada')->orderBy('id')->get(['id', 'nomor_antrean']);

        foreach ($lama as $p) {
            DB::table('pengajuan_pinjaman')->where('id', $p->id)->update([
                'status'        => 'antrean',
                'nomor_antrean' => $p->nomor_antrean ?: ++$nomor,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('pengajuan_pinjaman', function (Blueprint $table) {
            $table->dropColumn('alasan_prioritas');
        });
    }
};
