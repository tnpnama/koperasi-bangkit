<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiDana extends Model
{
    protected $table = 'transaksi_dana';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'dibatalkan_pada' => 'datetime'];
    }

    public function batal(): bool
    {
        return $this->dibatalkan_pada !== null;
    }
}
