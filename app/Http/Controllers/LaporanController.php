<?php

namespace App\Http\Controllers;

use App\Models\PeriodeShu;
use App\Models\PinjamanCair;
use App\Models\RiwayatCetak;
use App\Support\Xlsx;
use App\Support\Angsuran;
use App\Support\Laporan;
use App\Support\Penagihan;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    // ===== Pusat laporan =====
    public function index(Request $request)
    {
        return view('laporan.index', [
            'pinjaman'    => PinjamanCair::orderByDesc('tanggal_cair')->orderByDesc('id')->get(),
            'riwayat'     => RiwayatCetak::orderByDesc('id')->limit(100)->get(),
            'periodeShu'  => PeriodeShu::where('status', 'ditutup')->orderByDesc('selesai')->get(),
            'bulan'       => now()->month,
            'tahun'       => now()->year,
            'daftarTahun' => range(now()->year, 2020),
        ]);
    }

    // Dipanggil dari halaman pratinjau tepat sebelum jendela cetak dibuka
    public function catat(Request $request)
    {
        $data = $request->validate([
            'jenis'   => ['required', 'in:neraca,buku-kas,simpanan,piutang,shu,surat-perjanjian,surat-piutang'],
            'judul'   => ['required', 'string', 'max:250'],
            'periode' => ['nullable', 'string', 'max:250'],
        ]);
        RiwayatCetak::catat($data['jenis'], $data['judul'], $data['periode'] ?? null, 'cetak');

        return response()->json(['ok' => true]);
    }

    // ===== Laporan-laporan =====
    public function neraca(Request $request)
    {
        [$bulan, $tahun] = $this->periode($request);

        return $this->tampilkan(Laporan::neraca($bulan, $tahun), $request, 'neraca');
    }

    public function bukuKas(Request $request)
    {
        [$bulan, $tahun] = $this->periode($request);

        return $this->tampilkan(Laporan::bukuKas($bulan, $tahun), $request, 'buku-kas');
    }

    public function simpanan(Request $request)
    {
        return $this->tampilkan(Laporan::simpanan(), $request, 'simpanan');
    }

    public function piutang(Request $request)
    {
        return $this->tampilkan(Laporan::piutang(), $request, 'piutang');
    }

    public function shu(Request $request)
    {
        $periodeId = $request->integer('periode') ?: null;

        // Kartu lama di halaman Ekspor mengirim tahun: pakai periode tertutup pada tahun itu kalau ada
        if (! $periodeId && $request->filled('tahun')) {
            $periodeId = \App\Models\PeriodeShu::where('status', 'ditutup')
                ->whereYear('selesai', (int) $request->input('tahun'))->orderByDesc('id')->value('id');
        }

        return $this->tampilkan(Laporan::shu($periodeId), $request, 'shu');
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
            'peringatan' => $jenis === 'perjanjian'
                ? ['Pasal-pasal di surat ini adalah contoh dasar dari ketentuan koperasi. Baca dan sesuaikan dulu (klik teksnya) sebelum dicetak untuk ditandatangani.']
                : ['Denda dihitung per hari ini dan bisa bertambah kalau tagihan belum dilunasi. Cetak ulang kalau tanggalnya sudah lewat.'],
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

    // format=xlsx mengunduh Excel, selain itu tampil untuk dicetak
    private function tampilkan(array $laporan, Request $request, string $jenis)
    {
        $koperasi = config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa');
        $format = $request->input('format');

        if ($format === 'xlsx') {
            RiwayatCetak::catat($jenis, $laporan['judul'], $laporan['periode'], 'xlsx');
            $isi = Xlsx::dariLaporan($laporan, $koperasi);
            $nama = Laporan::namaBerkas($laporan['judul'], $laporan['periode']) . '.xlsx';

            return response()->streamDownload(function () use ($isi) {
                echo $isi;
            }, $nama, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        }

        if ($format === 'csv') {   // tautan lama
            RiwayatCetak::catat($jenis, $laporan['judul'], $laporan['periode'], 'xlsx');
            $teks = Laporan::csv($laporan, $koperasi);
            $nama = Laporan::namaBerkas($laporan['judul'], $laporan['periode']) . '.csv';

            return response()->streamDownload(function () use ($teks) {
                echo "\xEF\xBB\xBF" . $teks;
            }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('laporan.cetak', [
            'laporan'    => $laporan,
            'jenis'      => $jenis,
            'peringatan' => $laporan['peringatan'] ?? [],
            'unduhUrl'   => $request->fullUrlWithQuery(['format' => 'xlsx']),
        ]);
    }
}
