<?php

namespace App\Http\Controllers;

use App\Models\PembayaranPinjaman;
use App\Models\PinjamanCair;
use App\Support\Penagihan;
use App\Support\Pinjaman;
use Carbon\Carbon;
use Illuminate\Http\Request;
use RuntimeException;

class PembayaranController extends Controller
{
    // ===== Form pembayaran + riwayat bulan ini =====
    public function index(Request $request)
    {
        $aktif = PinjamanCair::with(['user', 'cicilan'])
            ->where('status', 'aktif')
            ->orderBy('nama_anggota')
            ->get();

        // Daftar untuk kotak pencarian: hanya anggota yang punya pinjaman aktif
        $daftarAnggota = $aktif->groupBy('user_id')->map(function ($grup) {
            $u = $grup->first()->user;

            return [
                'id'       => $u->id,
                'nama'     => $grup->first()->nama_anggota,
                'nip'      => $u->nip ?: '',
                'aktif'    => $u->status === 'aktif',
                'pinjaman' => $grup->map(fn ($p) => [
                    'id'    => $p->id,
                    'label' => $p->labelJenis() . ' — ' . Pinjaman::rp($p->nominal) . ' (sisa tagihan ' . Pinjaman::rp($p->sisaTagihan()) . ')',
                ])->values()->all(),
            ];
        })->sortBy('nama')->values()->all();

        // Kalau dibuka dari halaman detail pinjaman, langsung pilih pinjamannya
        $userIdAwal = null;
        $pinjamanAwal = null;
        if ($pilih = $aktif->firstWhere('id', $request->integer('pinjaman'))) {
            $userIdAwal = $pilih->user_id;
            $pinjamanAwal = $pilih->id;
        }

        $bulan = (string) $request->input('bulan');
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = today()->format('Y-m');
        }
        $awal = Carbon::createFromFormat('Y-m-d', $bulan . '-01');

        $riwayat = PembayaranPinjaman::with('pinjaman')
            ->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->get();

        return view('pembayaran.index', compact('daftarAnggota', 'userIdAwal', 'pinjamanAwal', 'riwayat', 'bulan'));
    }

    // ===== Rincian tagihan per tanggal (dipakai kotak informasi di form) =====
    public function pratinjau(Request $request)
    {
        $p = PinjamanCair::find($request->integer('pinjaman'));

        if (! $p || $p->status !== 'aktif') {
            return response()->json(['ok' => false, 'pesan' => 'Pinjaman tidak ditemukan atau sudah lunas.'], 404);
        }

        try {
            $per = Carbon::parse((string) $request->input('tanggal', today()->toDateString()))->startOfDay();
        } catch (\Throwable $e) {
            $per = today();
        }
        if ($per->gt(today())) {
            $per = today();
        }

        $r = Penagihan::pratinjau($p, $per);

        return response()->json([
            'ok'                => true,
            'jenis'             => $p->labelJenis(),
            'cicilan_per_bulan' => $p->jenis === 'bulanan' ? (int) $p->cicilan_per_bulan : null,
            'tagihan'           => $r['tagihan'],
            'denda'             => $r['denda'],
            'total'             => $r['total'],
            'anjuran'           => $r['anjuran'],
            'sisa_cicilan'      => $r['sisa_cicilan'],
            'tempo_berikut'     => $r['tempo_berikut'],
            'terlambat'         => $r['terlambat'],
            'tanggal_minimal'   => $r['tanggal_minimal'],
            'tanggal_dipakai'   => $per->toDateString(),
        ]);
    }

    // ===== Simpan pembayaran =====
    public function simpan(Request $request)
    {
        $request->merge(['jumlah' => Pinjaman::angka($request->input('jumlah'))]);

        $data = $request->validate([
            'pinjaman_id' => ['required', 'integer', 'exists:pinjaman,id'],
            'tanggal'     => ['required', 'date', 'before_or_equal:today'],
            'jumlah'      => ['required', 'integer', 'min:1', 'max:1000000000'],
            'sumber'      => ['required', 'in:' . implode(',', array_keys(Penagihan::SUMBER))],
            'keterangan'  => ['nullable', 'string', 'max:255'],
        ], [
            'pinjaman_id.required'   => 'Pilih anggota dan pinjamannya terlebih dahulu.',
            'pinjaman_id.exists'     => 'Pinjaman tidak ditemukan.',
            'tanggal.required'       => 'Tanggal pembayaran wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal pembayaran tidak boleh di masa depan.',
            'jumlah.required'        => 'Jumlah yang dibayar wajib diisi.',
            'jumlah.min'             => 'Jumlah yang dibayar minimal Rp 1.',
            'sumber.required'        => 'Pilih cara pembayaran.',
        ]);

        $pinjaman = PinjamanCair::findOrFail($data['pinjaman_id']);

        try {
            $hasil = Penagihan::bayar($pinjaman, $data['jumlah'], $data['tanggal'], $data['sumber'], $data['keterangan'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $pesan = 'Pembayaran ' . $pinjaman->nama_anggota . ' sebesar ' . Pinjaman::rp($data['jumlah'])
            . ' berhasil dicatat (cicilan ' . Pinjaman::rp($hasil['untuk_tagihan'])
            . ($hasil['untuk_denda'] > 0 ? ' + denda ' . Pinjaman::rp($hasil['untuk_denda']) : '') . ').';

        $pesan .= $hasil['lunas']
            ? ' Pinjaman ini sudah LUNAS.'
            : ' Sisa tagihan ' . Pinjaman::rp($hasil['sisa']) . '.';

        return redirect()->route('admin.pembayaran.index')->with('sukses', $pesan);
    }
}

