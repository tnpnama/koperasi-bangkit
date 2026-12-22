<?php

namespace App\Http\Controllers;

use App\Models\CocokKas;
use App\Support\Neraca;
use Illuminate\Http\Request;

class NeracaController extends Controller
{
    public function index(Request $request)
    {
        [$bulan, $tahun] = Neraca::periode($request);

        $n = Neraca::hitung($bulan, $tahun);
        $lalu = Neraca::bulanLalu($bulan, $tahun);
        $banding = $lalu ? Neraca::hitung($lalu[0], $lalu[1]) : null;

        return view('neraca.index', $n + [
            'banding'      => $banding,
            'bulanLalu'    => $lalu,
            'daftarTahun'  => range(now()->year, 2020),
            'cocokTerakhir' => Neraca::cocokTerakhir(),
            'riwayatCocok' => CocokKas::orderByDesc('tanggal')->orderByDesc('id')->limit(10)->get(),
        ]);
    }
}
