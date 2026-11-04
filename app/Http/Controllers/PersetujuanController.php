<?php

namespace App\Http\Controllers;

use App\Models\PengajuanLog;
use App\Models\PengajuanPinjaman;
use App\Support\Pinjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PersetujuanController extends Controller
{
    // ===== Daftar yang menunggu keputusan SuperAdmin =====
    public function index()
    {
        $menunggu = PengajuanPinjaman::where('status', 'disetujui_admin')
            ->orderBy('diproses_admin_pada')->orderBy('id')->get();

        $siapCair = PengajuanPinjaman::where('status', 'disetujui_superadmin')
            ->orderBy('diproses_superadmin_pada')->orderBy('id')->get();

        $dana = Pinjaman::danaTersedia();

        return view('persetujuan.index', compact('menunggu', 'siapCair', 'dana'));
    }

    // ===== Setuju =====
    public function setujui(Request $request, PengajuanPinjaman $pengajuan)
    {
        return $this->proses($pengajuan, 'Pengajuan disetujui. Pengurus sekarang bisa mencairkan dananya.', function ($p) use ($request) {
            // Dana pengajuan ini sudah dicadangkan, jadi sisa dana tidak boleh minus
            if (Pinjaman::danaTersedia()['tersedia'] < 0) {
                throw new RuntimeException('Dana koperasi sekarang tidak mencukupi untuk menyetujui pengajuan ini. Periksa simpanan dan pinjaman yang beredar.');
            }

            $p->status = 'disetujui_superadmin';
            $this->isiSuperadmin($p, $request);
            $p->save();

            PengajuanLog::catat($p->id, 'Disetujui SuperAdmin', $this->catatan($request) ?: null);
        });
    }

    // ===== Tolak (alasan wajib) =====
    public function tolak(Request $request, PengajuanPinjaman $pengajuan)
    {
        return $this->proses($pengajuan, 'Pengajuan ditolak.', function ($p) use ($request) {
            $catatan = $this->catatan($request);
            if ($catatan === '') {
                throw new RuntimeException('Alasan penolakan wajib diisi, supaya anggota tahu penyebabnya.');
            }

            $p->status = 'ditolak';
            $p->nomor_antrean = null;
            $this->isiSuperadmin($p, $request);
            $p->save();

            PengajuanLog::catat($p->id, 'Ditolak oleh SuperAdmin', $catatan);
        });
    }

    // ===== Bantuan =====
    private function proses(PengajuanPinjaman $pengajuan, string $pesanSukses, \Closure $aksi)
    {
        try {
            DB::transaction(function () use ($pengajuan, $aksi) {
                // Kunci barisnya agar dua SuperAdmin tidak memproses pengajuan yang sama bersamaan
                $p = PengajuanPinjaman::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

                if ($p->status !== 'disetujui_admin') {
                    throw new RuntimeException('Pengajuan ini tidak lagi menunggu persetujuan SuperAdmin (sudah diproses sebelumnya).');
                }

                $aksi($p);
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', $pesanSukses);
    }

    private function isiSuperadmin(PengajuanPinjaman $p, Request $request): void
    {
        $pelaku = auth()->user();

        $p->catatan_superadmin        = $this->catatan($request) ?: null;
        $p->diproses_superadmin_id    = $pelaku->id;
        $p->diproses_superadmin_nama  = $pelaku->nama_lengkap;
        $p->diproses_superadmin_pada  = now();
    }

    private function catatan(Request $request): string
    {
        return mb_substr(trim((string) $request->input('catatan')), 0, 500);
    }
}

