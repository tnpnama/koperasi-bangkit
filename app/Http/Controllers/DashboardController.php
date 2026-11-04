<?php

namespace App\Http\Controllers;

use App\Models\Cicilan;
use App\Models\PengajuanPinjaman;
use App\Models\PinjamanCair;
use App\Models\User;
use App\Support\Potongan;
use App\Support\Simpanan;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function admin()
    {
        $super   = auth()->user()->isSuperadmin();
        $hariIni = today();
        $tanggal = Carbon::now()->locale('id')->translatedFormat('l, j F Y');

        // Anggota dan simpanan
        $totalAnggota = User::where('role', 'anggota')->count();
        $tidakAktif   = User::where('role', 'anggota')->where('status', 'nonaktif')->count();

        $totalSimpanan = (int) array_sum(array_map('array_sum', Simpanan::saldoSemua()));
        $totalSimpananRingkas = Simpanan::ringkas($totalSimpanan);

        // Pinjaman aktif = sisa tagihan (pokok + jasa) yang belum dibayar
        $totalTagihan = (int) PinjamanCair::where('status', 'aktif')->sum('total_bayar');
        $totalDibayar = (int) Cicilan::whereHas('pinjaman', fn ($q) => $q->where('status', 'aktif'))->sum('dibayar');
        $pinjamanAktif = max($totalTagihan - $totalDibayar, 0);
        $pinjamanAktifRingkas = Simpanan::ringkas($pinjamanAktif);

        // Cicilan jatuh tempo bulan ini, ditambah yang sudah lewat dan belum dibayar
        $awal  = $hariIni->copy()->startOfMonth()->toDateString();
        $akhir = $hariIni->copy()->endOfMonth()->toDateString();

        $jumlahCicilanBulanIni = Cicilan::whereBetween('jatuh_tempo', [$awal, $akhir])->count();
        $namaBulanIni = Carbon::now()->locale('id')->translatedFormat('F Y');

        $daftarCicilan = Cicilan::with('pinjaman')
            ->where(function ($q) use ($awal, $akhir, $hariIni) {
                $q->whereBetween('jatuh_tempo', [$awal, $akhir])
                    ->orWhere(function ($q2) use ($hariIni) {
                        $q2->whereColumn('dibayar', '<', 'jumlah')
                            ->whereDate('jatuh_tempo', '<', $hariIni->toDateString());
                    });
            })
            ->orderByRaw('(dibayar >= jumlah) asc')
            ->orderBy('jatuh_tempo')
            ->orderBy('id')
            ->limit(6)
            ->get();

        // Pengajuan
        $jumlahMenunggu = PengajuanPinjaman::where('status', 'disetujui_admin')->count();

        $menunggu = $super
            ? PengajuanPinjaman::where('status', 'disetujui_admin')->orderBy('diproses_admin_pada')->orderBy('id')->limit(5)->get()
            : collect();

        $pengajuanTerbaru = $super
            ? collect()
            : PengajuanPinjaman::orderByDesc('id')->limit(5)->get();

        return view('dashboard.admin', compact(
            'tanggal', 'totalAnggota', 'tidakAktif',
            'totalSimpanan', 'totalSimpananRingkas',
            'pinjamanAktif', 'pinjamanAktifRingkas',
            'jumlahCicilanBulanIni', 'namaBulanIni', 'daftarCicilan',
            'jumlahMenunggu', 'menunggu', 'pengajuanTerbaru'
        ));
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
