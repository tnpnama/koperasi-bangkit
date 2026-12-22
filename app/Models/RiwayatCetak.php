<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatCetak extends Model
{
    protected $table = 'riwayat_cetak';

    protected $guarded = [];

    public static function catat(string $jenis, string $judul, ?string $periode, string $format): self
    {
        $u = auth()->user();

        return self::create([
            'user_id'          => $u?->id,
            'dicetak_oleh_nama' => $u?->nama_lengkap ?? '-',
            'jenis'            => $jenis,
            'judul'            => mb_substr($judul, 0, 250),
            'periode'          => $periode !== null ? mb_substr($periode, 0, 250) : null,
            'format'           => $format,
        ]);
    }
}
