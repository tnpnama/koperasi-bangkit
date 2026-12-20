<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanData extends Model
{
    protected $table = 'pengajuan_data';

    protected $fillable = [
        'user_id',
        'data_lama',
        'data_baru',
        'alasan',
        'status',
        'diputuskan_oleh_id',
        'diputuskan_oleh_nama',
        'diputuskan_pada',
        'alasan_tolak',
    ];

    protected function casts(): array
    {
        return [
            'data_lama'       => 'array',
            'data_baru'       => 'array',
            'diputuskan_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function menunggu(): bool
    {
        return $this->status === 'menunggu';
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'menunggu'  => 'Menunggu',
            'disetujui' => 'Disetujui',
            'ditolak'   => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
            default     => (string) $this->status,
        };
    }

    // Kelas warna pill di tema (lihat layouts/app.blade.php)
    public function kelasPill(): string
    {
        return match ($this->status) {
            'menunggu'  => 'pill-belum',
            'disetujui' => 'pill-lunas',
            'ditolak'   => 'pill-telat',
            default     => 'pill-abu',
        };
    }
}
