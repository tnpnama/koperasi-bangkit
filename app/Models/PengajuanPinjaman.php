<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PengajuanPinjaman extends Model
{
    protected $table = 'pengajuan_pinjaman';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'diproses_admin_pada'      => 'datetime',
            'diproses_superadmin_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(PengajuanLog::class, 'pengajuan_id')->orderBy('id');
    }

    // Pinjaman yang terbentuk setelah dana dicairkan
    public function pinjamanCair(): HasOne
    {
        return $this->hasOne(PinjamanCair::class, 'pengajuan_id');
    }

    public function labelStatus(): string
    {
        return config('pinjaman.status')[$this->status] ?? $this->status;
    }

    public function kelasPill(): string
    {
        return match ($this->status) {
            'menunggu_review'                       => 'pill-belum',
            'antrean'                               => 'pill-biru',
            'cair', 'lunas'                         => 'pill-lunas',
            'ditolak'                               => 'pill-telat',
            default                                 => 'pill-abu',
        };
    }

    public function labelJenis(): string
    {
        return $this->jenis === 'bulanan' ? 'Bulanan' : 'Sebrakan';
    }

    public function tenorTeks(): string
    {
        return $this->jenis === 'bulanan' ? $this->tenor . ' bln' : 'maks. ' . $this->tenor . ' bln';
    }

    // Alasan penolakan, dari SuperAdmin kalau ditolak di tahap akhir, selain itu dari Admin
    public function alasanTolak(): ?string
    {
        return $this->catatan_superadmin ?: $this->catatan_admin;
    }
}
 