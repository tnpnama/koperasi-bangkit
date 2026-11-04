<?php

namespace App\Http\Controllers;

use App\Models\PengajuanLog;
use App\Models\PengajuanPinjaman;
use App\Support\Pinjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengajuanAdminController extends Controller
{
    // ===== Daftar =====
    public function index(Request $request)
    {
        $query = PengajuanPinjaman::query();

        $status = (string) $request->input('status');
        if (array_key_exists($status, config('pinjaman.status'))) {
            $query->where('status', $status);
        }

        $jenis = (string) $request->input('jenis');
        if (in_array($jenis, Pinjaman::JENIS, true)) {
            $query->where('jenis', $jenis);
        }

        if ($cari = trim((string) $request->input('cari'))) {
            $query->where('nama_anggota', 'like', "%{$cari}%");
        }

        $daftar = $query->orderByDesc('id')->paginate(10)->withQueryString();

        $jumlah = [
            'review'  => PengajuanPinjaman::where('status', 'menunggu_review')->count(),
            'admin'   => PengajuanPinjaman::where('status', 'disetujui_admin')->count(),
            'antrean' => PengajuanPinjaman::where('status', 'antrean')->count(),
        ];

        return view('pengajuan.index', compact('daftar', 'jumlah'));
    }

    // ===== Detail =====
    public function show(PengajuanPinjaman $pengajuan)
    {
        $pengajuan->load('user', 'riwayat');

        $pemohon       = $pengajuan->user;
        $saldo         = $pemohon->saldoSimpanan();
        $pinjamanAktif = (int) PengajuanPinjaman::where('user_id', $pemohon->id)->where('status', 'cair')->sum('nominal');
        $dana          = Pinjaman::danaTersedia();
        $jumlahAntrean = PengajuanPinjaman::where('status', 'antrean')->count();
        $posisi        = Pinjaman::posisiAntrean($pengajuan);

        $alasanBlok = in_array($pengajuan->status, ['menunggu_review', 'antrean'], true)
            ? Pinjaman::alasanBelumBisaDisetujui($pengajuan, $dana)
            : null;

        return view('pengajuan.show', compact(
            'pengajuan', 'pemohon', 'saldo', 'pinjamanAktif', 'dana', 'jumlahAntrean', 'posisi', 'alasanBlok'
        ));
    }

    // ===== Keputusan =====
    public function setujui(Request $request, PengajuanPinjaman $pengajuan)
    {
        return $this->jalankan($pengajuan, 'Pengajuan disetujui dan diteruskan ke SuperAdmin.', function ($p) use ($request) {
            if ($alasan = Pinjaman::alasanBelumBisaDisetujui($p)) {
                throw new \RuntimeException($alasan);
            }

            $p->status = 'disetujui_admin';
            $p->nomor_antrean = null;
            $this->isiAdmin($p, $request);
            $p->save();

            PengajuanLog::catat($p->id, 'Disetujui Admin, diteruskan ke SuperAdmin', $this->catatan($request) ?: null);
        });
    }

    public function antrean(Request $request, PengajuanPinjaman $pengajuan)
    {
        return $this->jalankan($pengajuan, 'Pengajuan dimasukkan ke antrean.', function ($p) use ($request) {
            if ($p->status === 'antrean') {
                throw new \RuntimeException('Pengajuan ini sudah berada di antrean.');
            }

            $nomor = (int) PengajuanPinjaman::max('nomor_antrean') + 1;

            $p->status = 'antrean';
            $p->nomor_antrean = $nomor;
            $this->isiAdmin($p, $request);
            $p->save();

            PengajuanLog::catat($p->id, "Dimasukkan ke antrean (nomor {$nomor})", $this->catatan($request) ?: null);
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

                if (! in_array($p->status, ['menunggu_review', 'antrean'], true)) {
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