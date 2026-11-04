<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanLog extends Model
{
    protected $table = 'pengajuan_log';

    protected $fillable = ['pengajuan_id', 'aksi', 'keterangan', 'oleh_id', 'oleh_nama'];

    // Mencatat satu langkah proses beserta nama orang yang melakukannya (tersimpan sebagai tulisan)
    public static function catat(int $pengajuanId, string $aksi, ?string $keterangan = null): void
    {
        $pelaku = auth()->user();

        static::create([
            'pengajuan_id' => $pengajuanId,
            'aksi'         => $aksi,
            'keterangan'   => $keterangan,
            'oleh_id'      => $pelaku->id,
            'oleh_nama'    => $pelaku->nama_lengkap,
        ]);
    }
}