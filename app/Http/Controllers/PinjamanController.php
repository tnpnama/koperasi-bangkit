<?php

namespace App\Http\Controllers;

use App\Models\Cicilan;
use App\Models\PinjamanCair;
use App\Support\Penagihan;
use App\Support\Pinjaman;

class PinjamanController extends Controller
{
    // ===== Data Pinjaman (semua pinjaman yang sudah cair) =====
    public function index()
    {
        $hariIni = today()->toDateString();

        // Cicilan yang sudah lewat jatuh tempo dan belum lunas
        $telat = fn ($q) => $q->whereColumn('cicilan.dibayar', '<', 'cicilan.jumlah')
            ->whereDate('cicilan.jatuh_tempo', '<', $hariIni);

        $daftar = PinjamanCair::with('cicilan')->orderByRaw("status = 'aktif' desc")->orderByDesc('id')->get();

        // Kartu ringkasan
        $totalTagihan = (int) PinjamanCair::where('status', 'aktif')->sum('total_bayar');
        $totalDibayar = (int) Cicilan::whereHas('pinjaman', fn ($q) => $q->where('status', 'aktif'))->sum('dibayar');

        $ringkas = [
            'sisa'      => max($totalTagihan - $totalDibayar, 0),
            'peminjam'  => PinjamanCair::where('status', 'aktif')->distinct()->count('user_id'),
            'terlambat' => PinjamanCair::where('status', 'aktif')->whereHas('cicilan', $telat)->count(),
        ];

        return view('pinjaman.data', compact('daftar', 'ringkas'));
    }

    // ===== Detail satu pinjaman =====
    public function show(PinjamanCair $pinjaman)
    {
        $pinjaman->load('cicilan', 'pembayaran', 'pengajuan');

        $per = today();
        $pratinjau = $pinjaman->status === 'aktif'
            ? Penagihan::pratinjau($pinjaman, $per)
            : null;

        $cicilan = $pinjaman->cicilan->sortBy('ke')->values();
        $pembayaran = $pinjaman->pembayaran->sortByDesc(fn ($b) => $b->tanggal->format('Y-m-d') . sprintf('%010d', $b->id))->values();

        return view('pinjaman.detail', compact('pinjaman', 'pratinjau', 'cicilan', 'pembayaran', 'per'));
    }
}
