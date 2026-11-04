<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cicilan extends Model
{
    protected $table = 'cicilan';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'jatuh_tempo'   => 'date',
            'tanggal_lunas' => 'date',
        ];
    }

    public function pinjaman(): BelongsTo
    {
        return $this->belongsTo(PinjamanCair::class, 'pinjaman_id');
    }
}
 