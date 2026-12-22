<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogKonfigurasi extends Model
{
    protected $table = 'log_konfigurasi';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
