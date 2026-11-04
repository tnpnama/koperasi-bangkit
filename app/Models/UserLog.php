<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserLog extends Model
{
    protected $table = 'user_log';

    protected $fillable = [
        'user_id',
        'nama_saat_itu',
        'aksi',
        'keterangan',
        'dilakukan_oleh_id',
        'dilakukan_oleh_nama',
    ];
}