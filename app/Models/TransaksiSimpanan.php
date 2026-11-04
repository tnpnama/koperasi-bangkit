<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiSimpanan extends Model
{
    protected $table = 'transaksi_simpanan';

    protected $fillable = [
        'user_id', 'nama_anggota', 'jenis', 'nominal', 'bulan', 'tahun',
        'tanggal', 'status', 'keterangan', 'dicatat_oleh_id', 'dicatat_oleh_nama',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}