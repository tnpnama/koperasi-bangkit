<?php

namespace App\Http\Controllers;

use App\Models\Cicilan;
use App\Models\PengajuanPinjaman;
use App\Models\PinjamanCair;
use App\Support\Penagihan;
use App\Support\Pinjaman;
use Illuminate\Http\Request;
use RuntimeException;

class PinjamanController extends Controller
{
    // ===== Data Pinjaman (semua pinjaman yang sudah cair) =====
    public function index(Request $request)
    {
        $hariIni = today()->toDateString();

        // Cicilan yang sudah lewat jatuh tempo dan belum lunas
        $telat = fn ($q) => $q->whereColumn('cicilan.dibayar', '<', 'cicilan.jumlah')
            ->whereDate('cicilan.jatuh_tempo', '<', $hariIni);

        $query = PinjamanCair::with('cicilan');

        $jenis = (string) $request->input('jenis');
        if (in_array($jenis, Pinjaman::JENIS, true)) {
            $query->where('jenis', $jenis);
        }

        switch ($request->input('status')) {
            case 'lunas':
                $query->where('status', 'lunas');
                break;
            case 'terlambat':
                $query->where('status', 'aktif')->whereHas('cicilan', $telat);
                break;
            case 'aktif':
                $query->where('status', 'aktif')->whereDoesntHave('cicilan', $telat);
                break;
        }

        if ($cari = trim((string) $request->input('cari'))) {
            $query->where('nama_anggota', 'like', "%{$cari}%");
        }

        $daftar = $query->orderByRaw("status = 'aktif' desc")->orderByDesc('id')->paginate(10)->withQueryString();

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

    // ===== Pencairan dana (pengajuan yang sudah disetujui SuperAdmin) =====
    public function cairkan(Request $request, PengajuanPinjaman $pengajuan)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'metode'  => ['required', 'in:' . implode(',', array_keys(Penagihan::METODE_CAIR))],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.required'        => 'Tanggal pencairan wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal pencairan tidak boleh di masa depan.',
            'metode.required'         => 'Pilih cara pencairan.',
            'metode.in'               => 'Cara pencairan tidak valid.',
        ]);

        try {
            $pinjaman = Penagihan::cairkan($pengajuan, $data['tanggal'], $data['metode'], $data['catatan'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.pinjaman.show', $pinjaman)
            ->with('sukses', 'Dana ' . Pinjaman::rp($pinjaman->nominal) . ' untuk ' . $pinjaman->nama_anggota
                . ' berhasil dicairkan. Jadwal cicilan sudah dibuat otomatis.');
    }
}

