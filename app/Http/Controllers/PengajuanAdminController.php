<?php

namespace App\Http\Controllers;

use App\Models\PengajuanLog;
use App\Models\PengajuanPinjaman;
use App\Support\Pinjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengajuanAdminController extends Controller
{
    // ===== Daftar (tab dan pencarian diatur di halaman) =====
    public function index()
    {
        $daftar = PengajuanPinjaman::orderByDesc('id')->get();

        return view('pengajuan.index', compact('daftar'));
    }

    // ===== Detail =====
    public function show(PengajuanPinjaman $pengajuan)
    {
        $pengajuan->load('user', 'riwayat');

        $pemohon       = $pengajuan->user;
        $saldo         = $pemohon->saldoSimpanan();
        $pinjamanAktif = (int) PengajuanPinjaman::where('user_id', $pemohon->id)->where('status', 'cair')->sum('nominal');
        $dana          = Pinjaman::danaTersedia();
        $posisi        = Pinjaman::posisiAntrean($pengajuan);
        $dilewati      = $pengajuan->status === 'antrean' ? Pinjaman::yangDilewati($pengajuan) : [];

        return view('pengajuan.show', compact(
            'pengajuan', 'pemohon', 'saldo', 'pinjamanAktif', 'dana', 'posisi', 'dilewati'
        ));
    }

    // ===== Keputusan =====
    public function antrean(Request $request, PengajuanPinjaman $pengajuan)
    {
        return $this->jalankan($pengajuan, 'Pengajuan dimasukkan ke antrean, menunggu persetujuan SuperAdmin.', function ($p) use ($request) {
            $nomor = (int) PengajuanPinjaman::max('nomor_antrean') + 1;

            $p->status = 'antrean';
            $p->nomor_antrean = $nomor;
            $this->isiAdmin($p, $request);
            $p->save();

            PengajuanLog::catat($p->id, "Diperiksa Admin, masuk antrean (nomor {$nomor})", $this->catatan($request) ?: null);
        });
    }

    public function tolak(Request $request, PengajuanPinjaman $pengajuan)
    {
        return $this->jalankan($pengajuan, 'Pengajuan ditolak.', function ($p) use ($request) {
            $catatan = $this->catatan($request);
            if ($catatan === '') {
                throw new \RuntimeException('Alasan penolakan wajib diisi pada kolom catatan, supaya anggota tahu penyebabnya.');
            }

            $p->status = 'ditolak';
            $p->nomor_antrean = null;
            $this->isiAdmin($p, $request);
            $p->save();

            PengajuanLog::catat($p->id, 'Ditolak oleh Admin', $catatan);
        });
    }

    // ===== Bantuan =====
    private function jalankan(PengajuanPinjaman $pengajuan, string $pesanSukses, \Closure $aksi)
    {
        try {
            DB::transaction(function () use ($pengajuan, $aksi) {
                // Kunci barisnya agar dua Admin tidak memproses pengajuan yang sama bersamaan
                $p = PengajuanPinjaman::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

                if ($p->status !== 'menunggu_review') {
                    throw new \RuntimeException('Pengajuan ini sudah diproses sebelumnya.');
                }

                $aksi($p);
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.pengajuan.show', $pengajuan)->with('sukses', $pesanSukses);
    }

    private function isiAdmin(PengajuanPinjaman $p, Request $request): void
    {
        $pelaku = auth()->user();

        $p->catatan_admin        = $this->catatan($request) ?: null;
        $p->diproses_admin_id    = $pelaku->id;
        $p->diproses_admin_nama  = $pelaku->nama_lengkap;
        $p->diproses_admin_pada  = now();
    }

    private function catatan(Request $request): string
    {
        return mb_substr(trim((string) $request->input('catatan')), 0, 500);
    }
}