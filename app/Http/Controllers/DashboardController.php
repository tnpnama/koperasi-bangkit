<?php

namespace App\Http\Controllers;

use App\Models\Cicilan;
use App\Models\PembayaranPinjaman;
use App\Models\PenarikanSimpanan;
use App\Models\PengajuanPinjaman;
use App\Models\PinjamanCair;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Pinjaman;
use App\Support\Potongan;
use App\Support\Simpanan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function admin()
    {
        $super     = auth()->user()->isSuperadmin();
        $hariIni   = today();
        $tanggal   = Carbon::now()->locale('id')->translatedFormat('l, j F Y');
        $namaBulan = config('koperasi.nama_bulan');

        $namaBulanIni = $namaBulan[$hariIni->month] . ' ' . $hariIni->year;
        $awalBulan    = $hariIni->copy()->startOfMonth()->toDateString();
        $akhirBulan   = $hariIni->copy()->endOfMonth()->toDateString();

        // Angka ringkas untuk kartu ("Rp 2,3 jt"). Angka negatif diberi tanda minus di depan.
        $ringkas = fn (int $n) => $n < 0 ? '-' . Simpanan::ringkas(-$n) : Simpanan::ringkas($n);

        // ===== Kartu 1: Anggota =====
        $anggota          = fn () => User::where('role', 'anggota');
        $totalAnggota     = $anggota()->count();
        $tidakAktif       = $anggota()->where('status', 'nonaktif')->count();
        $aktifAnggota     = $totalAnggota - $tidakAktif;
        $jumlahAdmin      = $anggota()->where('is_admin', true)->count();
        $jumlahSuperadmin = User::where('role', 'superadmin')->count();
        $baruBulanIni     = $anggota()->where('created_at', '>=', $awalBulan)->count();
        $punyaPinjaman    = PinjamanCair::where('status', 'aktif')->distinct()->count('user_id');

        // ===== Kartu 2: Simpanan =====
        $perJenis = array_fill_keys(Simpanan::JENIS, 0);
        foreach (Simpanan::saldoSemua() as $saldoAnggota) {
            foreach ($saldoAnggota as $jenis => $nilai) {
                $perJenis[$jenis] += $nilai;
            }
        }
        $totalSimpanan = (int) array_sum($perJenis);
        $labelJenis    = config('koperasi.jenis_simpanan');

        $masukBulanIni = (int) TransaksiSimpanan::where('status', 'lunas')
            ->where('tahun', $hariIni->year)->where('bulan', $hariIni->month)->sum('nominal');
        $tarikBulanIni = (int) PenarikanSimpanan::whereBetween('tanggal', [$awalBulan, $akhirBulan])->sum('nominal');
        $rataSimpanan  = $totalAnggota > 0 ? intdiv($totalSimpanan, $totalAnggota) : 0;

        // ===== Kartu 3: Pinjaman beredar (sisa tagihan pokok + jasa yang belum dibayar) =====
        $jumlahPinjamanAktif = PinjamanCair::where('status', 'aktif')->count();
        $totalTagihan        = (int) PinjamanCair::where('status', 'aktif')->sum('total_bayar');
        $cicilanAktif        = fn () => Cicilan::whereHas('pinjaman', fn ($q) => $q->where('status', 'aktif'));
        $totalDibayar        = (int) $cicilanAktif()->sum('dibayar');
        $pinjamanAktif       = max($totalTagihan - $totalDibayar, 0);

        $telat            = $cicilanAktif()->whereColumn('dibayar', '<', 'jumlah')
            ->whereDate('jatuh_tempo', '<', $hariIni->toDateString());
        $jumlahTelat      = (clone $telat)->count();
        $nominalTunggakan = (int) (clone $telat)->sum(DB::raw('jumlah - dibayar'));

        // ===== Kartu 4: Dana tersedia =====
        $dana = Pinjaman::danaTersedia();

        // ===== Daftar cicilan belum lunas: yang sudah lewat + yang jatuh tempo sampai akhir bulan ini =====
        $kueriCicilan = $cicilanAktif()->whereColumn('dibayar', '<', 'jumlah')
            ->whereDate('jatuh_tempo', '<=', $akhirBulan);
        $totalDaftarCicilan = (clone $kueriCicilan)->count();

        $barisCicilan = $kueriCicilan->with('pinjaman')
            ->orderBy('jatuh_tempo')->orderBy('id')->limit(6)->get()
            ->map(function ($c) use ($hariIni) {
                // Selisih hari: negatif = sudah lewat
                $selisih = (int) round(
                    ($c->jatuh_tempo->copy()->startOfDay()->timestamp - $hariIni->copy()->startOfDay()->timestamp) / 86400
                );

                if ($selisih < 0) {
                    [$status, $kelas] = ['Terlambat ' . abs($selisih) . ' hari', 'pill-telat'];
                } elseif ($selisih === 0) {
                    [$status, $kelas] = ['Hari ini', 'pill-belum'];
                } else {
                    [$status, $kelas] = [$selisih . ' hari lagi', $selisih <= 3 ? 'pill-belum' : 'pill-abu'];
                }

                return [
                    'id'          => $c->id,
                    'pinjaman_id' => $c->pinjaman_id,
                    'nama'        => $c->pinjaman->nama_anggota,
                    'jenis'       => $c->pinjaman->labelJenis(),
                    'bulanan'     => $c->pinjaman->jenis === 'bulanan',
                    'tenor'       => (int) $c->pinjaman->tenor,
                    'ke'          => (int) $c->ke,
                    'jatuh_tempo' => $c->jatuh_tempo->format('d/m/Y'),
                    'jumlah'      => (int) $c->jumlah,
                    'dibayar'     => (int) $c->dibayar,
                    'sisa'        => max((int) $c->jumlah - (int) $c->dibayar, 0),
                    'sisa_denda'  => max((int) $c->denda - (int) $c->denda_dibayar, 0),
                    'status'      => $status,
                    'kelas'       => $kelas,
                ];
            })->all();

        // ===== Panel pengajuan pinjaman (beda menurut peran) =====
        $jumlahMenunggu = PengajuanPinjaman::where('status', 'disetujui_admin')->count();
        $perluDitinjau  = PengajuanPinjaman::where('status', 'menunggu_review')->count();

        // SuperAdmin: yang menunggu keputusan akhir
        $menunggu = $super
            ? PengajuanPinjaman::where('status', 'disetujui_admin')->orderBy('diproses_admin_pada')->orderBy('id')->limit(5)->get()
            : collect();

        // Admin: yang perlu ditinjau di urutan teratas, lalu pengajuan terbaru
        $pengajuanAdmin = $super
            ? collect()
            : PengajuanPinjaman::orderByRaw("CASE WHEN status = 'menunggu_review' THEN 0 ELSE 1 END")
                ->orderByDesc('id')->limit(5)->get();

        // ===== Grafik 6 bulan terakhir =====
        $grafik = $this->dataGrafik($hariIni);
        $grafikAdaData = array_sum($grafik['simpanan']) + array_sum($grafik['cicilan']) > 0;

        // ===== Aktivitas terbaru (dari data yang sama dengan Riwayat Neraca) =====
        $aktivitas = $this->aktivitasTerbaru($hariIni);

        return view('dashboard.admin', [
            'super' => $super, 'tanggal' => $tanggal, 'namaBulanIni' => $namaBulanIni,
            // kartu 1
            'totalAnggota' => $totalAnggota, 'tidakAktif' => $tidakAktif, 'aktifAnggota' => $aktifAnggota,
            'jumlahAdmin' => $jumlahAdmin, 'jumlahSuperadmin' => $jumlahSuperadmin,
            'baruBulanIni' => $baruBulanIni, 'punyaPinjaman' => $punyaPinjaman,
            // kartu 2
            'totalSimpanan' => $totalSimpanan, 'ringkasSimpanan' => $ringkas($totalSimpanan),
            'perJenis' => $perJenis, 'labelJenis' => $labelJenis,
            'masukBulanIni' => $masukBulanIni, 'tarikBulanIni' => $tarikBulanIni, 'rataSimpanan' => $rataSimpanan,
            // kartu 3
            'pinjamanAktif' => $pinjamanAktif, 'ringkasPinjaman' => $ringkas($pinjamanAktif),
            'jumlahPinjamanAktif' => $jumlahPinjamanAktif, 'totalTagihan' => $totalTagihan, 'totalDibayar' => $totalDibayar,
            'jumlahTelat' => $jumlahTelat, 'nominalTunggakan' => $nominalTunggakan,
            // kartu 4
            'dana' => $dana, 'ringkasDana' => $ringkas($dana['tersedia']),
            // panel
            'barisCicilan' => $barisCicilan, 'totalDaftarCicilan' => $totalDaftarCicilan,
            'jumlahMenunggu' => $jumlahMenunggu, 'perluDitinjau' => $perluDitinjau,
            'menunggu' => $menunggu, 'pengajuanAdmin' => $pengajuanAdmin,
            // grafik dan aktivitas
            'grafik' => $grafik, 'grafikAdaData' => $grafikAdaData, 'aktivitas' => $aktivitas,
        ]);
    }

    // Simpanan masuk dan cicilan diterima per bulan, 6 bulan terakhir (termasuk bulan ini)
    private function dataGrafik(Carbon $hariIni): array
    {
        $pendek = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $mulai  = $hariIni->copy()->startOfMonth()->subMonthsNoOverflow(5);

        $setoran = TransaksiSimpanan::where('status', 'lunas')
            ->whereRaw('(tahun * 100 + bulan) >= ?', [$mulai->year * 100 + $mulai->month])
            ->selectRaw('tahun, bulan, SUM(nominal) as total')
            ->groupBy('tahun', 'bulan')->get()
            ->mapWithKeys(fn ($r) => [sprintf('%04d-%02d', $r->tahun, $r->bulan) => (int) $r->total]);

        $bayar = PembayaranPinjaman::whereDate('tanggal', '>=', $mulai->toDateString())
            ->get(['tanggal', 'jumlah'])
            ->groupBy(fn ($r) => $r->tanggal->format('Y-m'))
            ->map(fn ($g) => (int) $g->sum('jumlah'));

        $hasil = ['labels' => [], 'simpanan' => [], 'cicilan' => []];
        for ($i = 0; $i < 6; $i++) {
            $b = $mulai->copy()->addMonthsNoOverflow($i);
            $k = $b->format('Y-m');

            $hasil['labels'][]   = $pendek[$b->month] . ($i === 0 || $b->month === 1 ? ' ' . $b->year : '');
            $hasil['simpanan'][] = $setoran[$k] ?? 0;
            $hasil['cicilan'][]  = $bayar[$k] ?? 0;
        }

        return $hasil;
    }

    // Uang masuk dan keluar paling baru. Memakai sumber yang sama dengan halaman Riwayat Neraca,
    // jadi tidak ada tabel atau halaman baru.
    private function aktivitasTerbaru(Carbon $hariIni, int $batas = 8): array
    {
        $namaBulan = config('koperasi.nama_bulan');
        $hariTeks  = $hariIni->toDateString();
        $hasil     = [];

        foreach ([$hariIni->copy()->subMonthNoOverflow(), $hariIni] as $bln) {
            $periode = $namaBulan[$bln->month] . ' ' . $bln->year;
            $entri = Keuangan::kelompokkan(
                Keuangan::entri($bln->month, $bln->year),
                $periode,
                route('admin.simpanan-bulanan.index', ['bulan' => $bln->month, 'tahun' => $bln->year])
            );

            foreach ($entri as $e) {
                $gabungan = isset($e['banyak']);

                $hasil[] = [
                    // Setoran bulanan bertanggal akhir bulan; untuk urutan, tidak boleh melewati hari ini
                    'kunci'    => min($e['tanggal'], $hariTeks) . substr($e['urut'], 10),
                    'arah'     => $e['arah'],
                    'kategori' => $e['kategori'],
                    'judul'    => Keuangan::KATEGORI[$e['kategori']][0],
                    'nama'     => $e['nama'],
                    'ket'      => $e['ket'],
                    'via'      => $e['via'],
                    'jumlah'   => (int) $e['jumlah'],
                    'url'      => $e['url'],
                    'waktu'    => $gabungan
                        ? 'Periode ' . $periode
                        : Carbon::parse($e['tanggal'])->locale('id')->translatedFormat('j M Y'),
                    'waktu_penuh' => $gabungan
                        ? 'Periode ' . $periode
                        : Carbon::parse($e['tanggal'])->locale('id')->translatedFormat('l, j F Y'),
                    'pokok'    => $e['pokok'] ?? null,
                    'jasa'     => $e['jasa'] ?? null,
                    'denda'    => $e['denda'] ?? null,
                ];
            }
        }

        usort($hasil, fn ($a, $b) => strcmp($b['kunci'], $a['kunci']));

        return array_slice($hasil, 0, $batas);
    }

    public function anggota()
    {
        $user = auth()->user();
        $tanggal = Carbon::now()->locale('id')->translatedFormat('l, j F Y');

        $saldo = $user->saldoSimpanan();
        $simpanan = [
            'pokok'   => $saldo['pokok'],
            'wajib'   => $saldo['wajib'],
            'shr'     => $saldo['shr'],
            'lainnya' => $saldo['sukarela'],
            'total'   => $saldo['total'],
        ];

        $riwayat = Simpanan::riwayat($user, 5);

        // Pengajuan yang masih berjalan (pinjaman yang sudah cair ditampilkan di panel Pinjaman Aktif nanti)
        $pengajuan = PengajuanPinjaman::where('user_id', $user->id)
            ->whereIn('status', ['menunggu_review', 'disetujui_admin', 'antrean', 'disetujui_superadmin'])
            ->orderByDesc('id')
            ->get();

        // Kalau tidak ada yang berjalan, tampilkan pengajuan terakhir yang ditolak
        if ($pengajuan->isEmpty()) {
            $ditolak = PengajuanPinjaman::where('user_id', $user->id)->where('status', 'ditolak')->orderByDesc('id')->first();
            if ($ditolak) {
                $pengajuan = collect([$ditolak]);
            }
        }

        // Pinjaman yang sudah cair dan belum lunas
        $pinjamanAktif = PinjamanCair::with('cicilan')
            ->where('user_id', $user->id)
            ->where('status', 'aktif')
            ->orderBy('id')
            ->get();

        // Tagihan cicilan yang sudah jatuh tempo sampai akhir bulan ini (termasuk denda), untuk peringatan di dashboard
        $tagihan = ['pokok' => 0, 'jasa' => 0, 'denda' => 0, 'total' => 0];
        foreach ($pinjamanAktif as $pj) {
            $h = Potongan::untukPinjaman($pj);
            foreach ($tagihan as $k => $v) {
                $tagihan[$k] += $h[$k];
            }
        }
        $adaTelat = $pinjamanAktif->contains(fn ($pj) => $pj->terlambat());

        return view('dashboard.anggota', compact('tanggal', 'simpanan', 'riwayat', 'pengajuan', 'pinjamanAktif', 'tagihan', 'adaTelat'));
    }
}