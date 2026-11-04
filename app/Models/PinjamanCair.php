<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PinjamanCair extends Model
{
    protected $table = 'pinjaman';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal_cair'  => 'date',
            'tanggal_lunas' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanPinjaman::class, 'pengajuan_id');
    }
 
    public function cicilan(): HasMany
    {
        return $this->hasMany(Cicilan::class, 'pinjaman_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(PembayaranPinjaman::class, 'pinjaman_id');
    }

    public function labelJenis(): string
    {
        return $this->jenis === 'bulanan' ? 'Bulanan' : 'Sebrakan';
    }

    // Jumlah tagihan (pokok + jasa) yang sudah dibayar. Pakai $this->cicilan yang sudah dimuat.
    public function totalDibayar(): int
    {
        return (int) $this->cicilan->sum('dibayar');
    }

    public function sisaTagihan(): int
    {
        return max((int) $this->total_bayar - $this->totalDibayar(), 0);
    }

    public function persenLunas(): int
    {
        if ($this->total_bayar <= 0) {
            return 0;
        }

        return (int) min(100, round($this->totalDibayar() / $this->total_bayar * 100));
    }

    public function cicilanLunas(): int
    {
        return $this->cicilan->filter(fn ($c) => $c->dibayar >= $c->jumlah)->count();
    }

    // Tagihan berikutnya yang belum lunas (paling awal)
    public function cicilanBerikutnya(): ?Cicilan
    {
        return $this->cicilan->sortBy('ke')->first(fn ($c) => $c->dibayar < $c->jumlah);
    }

    public function terlambat(): bool
    {
        if ($this->status !== 'aktif') {
            return false;
        }

        $hariIni = today();

        return $this->cicilan->contains(
            fn ($c) => $c->dibayar < $c->jumlah && $c->jatuh_tempo->lt($hariIni)
        );
    }

    // aktif / terlambat / lunas
    public function statusTampil(): string
    {
        if ($this->status === 'lunas') {
            return 'lunas';
        }

        return $this->terlambat() ? 'terlambat' : 'aktif';
    }
}
 