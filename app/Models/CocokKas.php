<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CocokKas extends Model
{
    protected $table = 'cocok_kas';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}
