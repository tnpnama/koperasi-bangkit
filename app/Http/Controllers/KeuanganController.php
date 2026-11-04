<?php

namespace App\Http\Controllers;

use App\Support\Keuangan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class KeuanganController extends Controller
{
    private const PER_HALAMAN = 25;

    // ===== Riwayat dana koperasi (masuk dan keluar) =====
    public function riwayat(Request $request)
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

        $arah = in_array($request->input('arah'), ['masuk', 'keluar'], true) ? $request->input('arah') : null;
        $kategori = array_key_exists((string) $request->input('kategori'), Keuangan::KATEGORI) ? $request->input('kategori') : null;
        $cari = trim((string) $request->input('cari'));

        // Mencari nama anggota butuh daftar per anggota, jadi otomatis dirinci
        $rinci = $request->boolean('rinci') || $cari !== '';

        $awal = Carbon::create($tahun, $bulan, 1);
        $akhirBulan = $awal->copy()->endOfMonth();
        $namaBulan = config('koperasi.nama_bulan');

        // Ringkasan selalu dari seluruh catatan bulan itu, tidak terpengaruh filter
        $semua = Keuangan::entri($bulan, $tahun);
        $ringkas = Keuangan::ringkasan($semua);

        // Saldo: awal bulan + masuk - keluar harus sama dengan kas akhir bulan menurut Neraca
        $tglAwalKas = $awal->copy()->subDay();
        $saldoAwal = Keuangan::kasSampai($tglAwalKas->toDateString());
        $saldoAkhir = Keuangan::kasSampai($akhirBulan->toDateString());
        $selisih = $saldoAkhir - ($saldoAwal + $ringkas['masuk'] - $ringkas['keluar']);

        $daftar = $rinci
            ? $semua
            : Keuangan::kelompokkan(
                $semua,
                $namaBulan[$bulan] . ' ' . $tahun,
                route('admin.simpanan-bulanan.index', ['bulan' => $bulan, 'tahun' => $tahun])
            );
        $daftar = Keuangan::urutkan(Keuangan::saring($daftar, $arah, $kategori, $cari));

        $jumlahMasukTampil = array_sum(array_column(array_filter($daftar, fn ($e) => $e['arah'] === 'masuk'), 'jumlah'));
        $jumlahKeluarTampil = array_sum(array_column(array_filter($daftar, fn ($e) => $e['arah'] === 'keluar'), 'jumlah'));

        $h = LengthAwarePaginator::resolveCurrentPage();
        $halaman = new LengthAwarePaginator(
            array_slice($daftar, ($h - 1) * self::PER_HALAMAN, self::PER_HALAMAN),
            count($daftar),
            self::PER_HALAMAN,
            $h,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $modal = (int) config('pinjaman.modal_awal');
        $daftarTahun = range(now()->year, 2020);

        return view('neraca.riwayat', compact(
            'bulan', 'tahun', 'daftarTahun', 'arah', 'kategori', 'cari', 'rinci',
            'saldoAwal', 'saldoAkhir', 'selisih', 'ringkas', 'modal', 'tglAwalKas',
            'halaman', 'jumlahMasukTampil', 'jumlahKeluarTampil'
        ));
    }
}