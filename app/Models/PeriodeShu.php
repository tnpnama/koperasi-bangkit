<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodeShu extends Model
{
    protected $table = 'periode_shu';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['mulai' => 'date', 'selesai' => 'date', 'tanggal_rat' => 'date', 'ditutup_pada' => 'datetime'];
    }

    public function hasil(): HasMany
    {
        return $this->hasMany(ShuTahunan::class, 'periode_id');
    }

    public function ditutup(): bool
    {
        return $this->status === 'ditutup';
    }

    // Periode yang sedang berjalan. Kalau belum ada, dibuat: mulai dari bulan setoran paling awal (atau Januari tahun ini).
    public static function berjalan(): self
    {
        $p = self::where('status', 'berjalan')->orderByDesc('id')->first();
        if ($p) {
            return $p;
        }

        $akhirTerakhir = self::where('status', 'ditutup')->max('selesai');
        if ($akhirTerakhir) {
            $mulai = \Carbon\Carbon::parse($akhirTerakhir)->addDay()->startOfMonth();
        } else {
            $paling = TransaksiSimpanan::where('status', 'lunas')->orderBy('tahun')->orderBy('bulan')->first(['tahun', 'bulan']);
            $mulai = $paling ? \Carbon\Carbon::create($paling->tahun, $paling->bulan, 1) : now()->startOfYear();
        }

        return self::create(['nama' => 'Periode ' . $mulai->year, 'mulai' => $mulai->toDateString(), 'status' => 'berjalan']);
    }
}
