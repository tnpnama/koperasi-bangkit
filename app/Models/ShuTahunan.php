<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShuTahunan extends Model
{
    protected $table = 'shu_tahunan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal_bagi' => 'date'];
    }
}