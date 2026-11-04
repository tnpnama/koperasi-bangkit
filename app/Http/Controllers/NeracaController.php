<?php

namespace App\Http\Controllers;

use App\Models\PembayaranPinjaman;
use App\Models\PinjamanCair;
use App\Support\Pinjaman;
use App\Support\Simpanan;
use Carbon\Carbon;
use Illuminate\Http\Request;

class NeracaController extends Controller
{
    public function index(Request $request)
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);

        if ($bulan < 1 || $bulan > 12) {
            $bulan = now()->month;
        }
        if ($tahun < 2020 || $tahun > now()->year) {
            $tahun = now()->year;
        }
        // Periode di masa depan belum ada datanya
        if ($tahun * 100 + $bulan > now()->year * 100 + now()->month) {
            $bulan = now()->month;
            $tahun = now()->year;
        }

        $periodeIni = $bulan === now()->month && $tahun === now()->year;
        $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth();
        $sampai = ($periodeIni ? today() : $akhirBulan)->toDateString();

        // Simpanan anggota sampai tanggal itu
        $perJenis = array_fill_keys(Simpanan::JENIS, 0);
        foreach (Simpanan::saldoSemua($tahun * 100 + $bulan, $sampai) as $saldo) {
            foreach (Simpanan::JENIS as $j) {
                $perJenis[$j] += $saldo[$j];
            }
        }
        $simpanan = array_sum($perJenis);

        $modal = (int) config('pinjaman.modal_awal');

        // Pinjaman yang sudah dicairkan, dan uang pembayaran yang sudah masuk
        $dicairkan = (int) PinjamanCair::whereDate('tanggal_cair', '<=', $sampai)->sum('nominal');

        $masuk = 0;
        $pokokKembali = 0;
        $pembayaran = PembayaranPinjaman::with('pinjaman:id,nominal,total_bayar')
            ->whereDate('tanggal', '<=', $sampai)->get();

        foreach ($pembayaran as $b) {
            $masuk += (int) $b->jumlah;

            // Bagian pokok dari pembayaran diperkirakan menurut perbandingan pokok : total tagihan pinjaman itu
            $p = $b->pinjaman;
            if ($p && $p->total_bayar > 0) {
                $pokokKembali += (int) round($b->untuk_tagihan * $p->nominal / $p->total_bayar);
            }
        }

        $jasaDiterima = $masuk - $pokokKembali;   // jasa + denda yang sudah diterima

        // Aktiva
        $kas = $simpanan + $modal + $masuk - $dicairkan;
        $piutang = $dicairkan - $pokokKembali;
        $totalAktiva = $kas + $piutang;

        // Pasiva
        $totalPasiva = $simpanan + $modal + $jasaDiterima;

        $dicadangkan = $periodeIni ? Pinjaman::danaTersedia()['dicadangkan'] : 0;
        $daftarTahun = range(now()->year, 2020);

        return view('neraca.index', compact(
            'bulan', 'tahun', 'periodeIni', 'sampai', 'daftarTahun',
            'perJenis', 'simpanan', 'modal', 'kas', 'piutang', 'jasaDiterima',
            'totalAktiva', 'totalPasiva', 'dicadangkan'
        ));
    }
}