<?php

namespace App\Support;

use App\Models\CocokKas;
use App\Models\PembayaranPinjaman;
use App\Models\PinjamanCair;
use Carbon\Carbon;

/**
 * Hitungan Neraca satu bulan. Dipakai halaman Neraca dan laporan cetak, supaya angkanya selalu sama.
 *
 *   Kas     = simpanan + modal + pembayaran pinjaman + pemasukan lain - pinjaman dicairkan - biaya - SHU dibagikan
 *   Piutang = pinjaman dicairkan - bagian pokok yang sudah kembali
 *   Pasiva  = simpanan + modal + "SHU berjalan" (jasa diterima + pemasukan lain - biaya - SHU dibagikan)
 */
class Neraca
{
    // Pembagian pembayaran jadi pokok dan jasa itu perkiraan (sama seperti Riwayat Dana)
    public static function hitung(int $bulan, int $tahun): array
    {
        $periodeIni = $bulan === now()->month && $tahun === now()->year;
        $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth();
        $sampai = ($periodeIni ? today() : $akhirBulan)->toDateString();

        $perJenis = array_fill_keys(Simpanan::JENIS, 0);
        foreach (Simpanan::saldoSemua($tahun * 100 + $bulan, $sampai) as $saldo) {
            foreach (Simpanan::JENIS as $j) {
                $perJenis[$j] += $saldo[$j];
            }
        }
        $simpanan = array_sum($perJenis);
        $modal = (int) config('pinjaman.modal_awal');

        $dicairkan = (int) PinjamanCair::whereDate('tanggal_cair', '<=', $sampai)->sum('nominal');

        $masuk = 0;
        $pokokKembali = 0;
        foreach (PembayaranPinjaman::with('pinjaman:id,nominal,total_bayar')->whereDate('tanggal', '<=', $sampai)->get() as $b) {
            $masuk += (int) $b->jumlah;
            $p = $b->pinjaman;
            if ($p && $p->total_bayar > 0) {
                $pokokKembali += (int) round($b->untuk_tagihan * $p->nominal / $p->total_bayar);
            }
        }

        $jasaDiterima = $masuk - $pokokKembali;
        $pemasukanLain = Keuangan::danaLainSampai($sampai, 'masuk');
        $biaya = Keuangan::danaLainSampai($sampai, 'keluar');
        $shuDibagikan = Keuangan::shuDibagikanSampai($sampai);

        $kas = $simpanan + $modal + $masuk + $pemasukanLain - $dicairkan - $biaya - $shuDibagikan;
        $piutang = $dicairkan - $pokokKembali;
        $shuBerjalan = $jasaDiterima + $pemasukanLain - $biaya - $shuDibagikan;

        return [
            'bulan' => $bulan, 'tahun' => $tahun, 'periodeIni' => $periodeIni, 'sampai' => $sampai,
            'perJenis' => $perJenis, 'simpanan' => $simpanan, 'modal' => $modal,
            'kas' => $kas, 'piutang' => $piutang,
            'jasaDiterima' => $jasaDiterima, 'pemasukanLain' => $pemasukanLain, 'biaya' => $biaya,
            'shuDibagikan' => $shuDibagikan, 'shuBerjalan' => $shuBerjalan,
            'totalAktiva' => $kas + $piutang,
            'totalPasiva' => $simpanan + $modal + $shuBerjalan,
        ];
    }

    // Bulan sebelumnya (untuk perbandingan). null kalau sebelum 2020.
    public static function bulanLalu(int $bulan, int $tahun): ?array
    {
        $t = Carbon::create($tahun, $bulan, 1)->subMonth();

        return $t->year < 2020 ? null : [$t->month, $t->year];
    }

    public static function cocokTerakhir(): ?CocokKas
    {
        return CocokKas::orderByDesc('tanggal')->orderByDesc('id')->first();
    }

    // Bulan dan tahun dari isian halaman. Isian salah atau masa depan diganti bulan ini.
    public static function periode(\Illuminate\Http\Request $request): array
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);

        if ($bulan < 1 || $bulan > 12) {
            $bulan = now()->month;
        }
        if ($tahun < 2020 || $tahun > now()->year) {
            $tahun = now()->year;
        }
        if ($tahun * 100 + $bulan > now()->year * 100 + now()->month) {
            $bulan = now()->month;
            $tahun = now()->year;
        }

        return [$bulan, $tahun];
    }
}
