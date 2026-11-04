<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembayaranPinjaman extends Model
{
    protected $table = 'pembayaran_pinjaman';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function pinjaman(): BelongsTo
    {
        return $this->belongsTo(PinjamanCair::class, 'pinjaman_id');
    }
}
 