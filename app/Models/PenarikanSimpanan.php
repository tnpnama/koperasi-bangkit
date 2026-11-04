<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenarikanSimpanan extends Model
{
    protected $table = 'penarikan_simpanan';

    protected $fillable = [
        'user_id', 'nama_anggota', 'jenis', 'nominal',
        'tanggal', 'keterangan', 'dicatat_oleh_id', 'dicatat_oleh_nama',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}