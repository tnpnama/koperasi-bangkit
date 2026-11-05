<?php

namespace App\Http\Controllers;

use App\Models\PinjamanCair;
use App\Support\Angsuran;
use App\Support\Laporan;
use App\Support\Penagihan;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    // ===== Pusat laporan =====
    public function index(Request $request)
    {
        $cari = trim((string) $request->input('cari'));

        $pinjaman = PinjamanCair::query()
            ->when($cari !== '', fn ($q) => $q->where('nama_anggota', 'like', "%{$cari}%"))
            ->orderByDesc('tanggal_cair')->orderByDesc('id')
            ->limit(30)->get();

        return view('laporan.index', [
            'pinjaman'    => $pinjaman,
            'cari'        => $cari,
            'bulan'       => now()->month,
            'tahun'       => now()->year,
            'daftarTahun' => range(now()->year, 2020),
        ]);
    }

    // ===== Laporan-laporan =====
    public function neraca(Request $request)
    {
        [$bulan, $tahun] = $this->periode($request);

        return $this->tampilkan(Laporan::neraca($bulan, $tahun), $request);
    }

    public function bukuKas(Request $request)
    {
        [$bulan, $tahun] = $this->periode($request);

        return $this->tampilkan(Laporan::bukuKas($bulan, $tahun), $request);
    }

    public function simpanan(Request $request)
    {
        return $this->tampilkan(Laporan::simpanan(), $request);
    }

    public function piutang(Request $request)
    {
        return $this->tampilkan(Laporan::piutang(), $request);
    }

    public function shu(Request $request)
    {
        $tahun = (int) $request->input('tahun', now()->year);
        if ($tahun < 2020 || $tahun > now()->year) {
            $tahun = now()->year;
        }

        return $this->tampilkan(Laporan::shu($tahun), $request);
    }

    // ===== Surat untuk satu pinjaman =====
    public function surat(PinjamanCair $pinjaman, string $jenis)
    {
        abort_unless(in_array($jenis, ['perjanjian', 'piutang'], true), 404);

        $pinjaman->load(['user', 'cicilan', 'pembayaran']);
        $cicilan = $pinjaman->cicilan->sortBy('ke')->values();

        $hari = today();
        $ringkas = Angsuran::ringkas(Penagihan::barisDari($cicilan), $hari, Penagihan::persenDenda());

        return view('laporan.surat-' . $jenis, [
            'p'          => $pinjaman,
            'anggota'    => $pinjaman->user,
            'cicilan'    => $cicilan,
            'pembayaran' => $pinjaman->pembayaran->sortBy('tanggal')->values(),
            'ringkas'    => $ringkas,
            'hari'       => $hari,
            'persenJasa' => str_replace('.', ',', (string) config('pinjaman.jasa_persen')),
            'persenDenda' => str_replace('.', ',', (string) Penagihan::persenDenda()),
        ]);
    }

    // ===== Bantuan =====
    private function periode(Request $request): array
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

        return [$bulan, $tahun];
    }

    // format=csv mengunduh Excel, selain itu tampil untuk dicetak
    private function tampilkan(array $laporan, Request $request)
    {
        $koperasi = config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa');

        if ($request->input('format') === 'csv') {
            $teks = Laporan::csv($laporan, $koperasi);
            $nama = Laporan::namaBerkas($laporan['judul'], $laporan['periode']) . '.csv';

            return response()->streamDownload(function () use ($teks) {
                echo "\xEF\xBB\xBF" . $teks;   // tanda UTF-8 supaya huruf dan angka terbaca benar di Excel
            }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('laporan.cetak', [
            'laporan'   => $laporan,
            'unduhUrl'  => $request->fullUrlWithQuery(['format' => 'csv']),
        ]);
    }
}