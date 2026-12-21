<?php

namespace App\Http\Controllers;

use App\Models\PengajuanLog;
use App\Models\PengajuanPinjaman;
use App\Models\PinjamanCair;
use App\Support\Penagihan;
use App\Support\Pinjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PersetujuanController extends Controller
{
    // ===== Antrean + riwayat yang sudah dicairkan =====
    public function index()
    {
        $antrean = PengajuanPinjaman::where('status', 'antrean')->orderBy('nomor_antrean')->get();
        $riwayat = PinjamanCair::with('pengajuan')->orderByDesc('tanggal_cair')->orderByDesc('id')->get();
        $dana = Pinjaman::danaTersedia();

        return view('persetujuan.index', compact('antrean', 'riwayat', 'dana'));
    }

    // ===== Setujui & Cairkan =====
    public function setujui(Request $request, PengajuanPinjaman $pengajuan)
    {
        $data = $request->validate([
            'tanggal'          => ['required', 'date', 'before_or_equal:today'],
            'metode'           => ['required', 'in:' . implode(',', array_keys(Penagihan::METODE_CAIR))],
            'catatan'          => ['nullable', 'string', 'max:255'],
            'alasan_prioritas' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.required'        => 'Tanggal pencairan wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal pencairan tidak boleh di masa depan.',
            'metode.required'         => 'Pilih cara pencairan.',
            'metode.in'               => 'Cara pencairan tidak valid.',
        ]);

        try {
            $pinjaman = Penagihan::cairkan($pengajuan, $data['tanggal'], $data['metode'], $data['catatan'] ?? null, $data['alasan_prioritas'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.pinjaman.show', $pinjaman)
            ->with('sukses', 'Pinjaman ' . $pinjaman->nama_anggota . ' disetujui dan dana ' . Pinjaman::rp($pinjaman->nominal) . ' dicairkan. Surat perjanjian sudah bisa dicetak.');
    }

    // ===== Tolak dari antrean (alasan wajib) =====
    public function tolak(Request $request, PengajuanPinjaman $pengajuan)
    {
        $catatan = mb_substr(trim((string) $request->input('catatan')), 0, 500);
        if ($catatan === '') {
            return back()->with('error', 'Alasan penolakan wajib diisi, supaya anggota tahu penyebabnya.');
        }

        try {
            DB::transaction(function () use ($pengajuan, $catatan) {
                $p = PengajuanPinjaman::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

                if ($p->status !== 'antrean') {
                    throw new RuntimeException('Pengajuan ini sudah tidak berada di antrean.');
                }

                $pelaku = auth()->user();
                $p->status = 'ditolak';
                $p->nomor_antrean = null;
                $p->catatan_superadmin = $catatan;
                $p->diproses_superadmin_id = $pelaku->id;
                $p->diproses_superadmin_nama = $pelaku->nama_lengkap;
                $p->diproses_superadmin_pada = now();
                $p->save();

                PengajuanLog::catat($p->id, 'Ditolak oleh SuperAdmin', $catatan);
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Pengajuan ditolak.');
    }
}
