<?php

namespace App\Http\Controllers;

use App\Models\ShuTahunan;
use App\Models\User;
use App\Support\Shu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShuController extends Controller
{
    private function tahunDipilih(Request $request): int
    {
        $tahun = (int) $request->input('tahun', now()->year);

        return ($tahun < 2020 || $tahun > now()->year) ? now()->year : $tahun;
    }

    // ===== Halaman Hitung SHU =====
    public function index(Request $request)
    {
        $tahun = $this->tahunDipilih($request);
        $tersimpan = ShuTahunan::where('tahun', $tahun)->orderBy('nama_anggota')->get();
        $terkunci = $tersimpan->isNotEmpty();

        if ($terkunci) {
            // Hasil resmi yang sudah disimpan: tidak dihitung ulang
            $status = User::whereIn('id', $tersimpan->pluck('user_id'))->pluck('status', 'id');
            $baris = $tersimpan->map(fn ($r) => [
                'user_id' => $r->user_id,
                'nama'    => $r->nama_anggota,
                'status'  => $status[$r->user_id] ?? 'aktif',
                'wajib'   => (int) $r->total_sim_wajib,
                'jasa'    => (int) $r->total_jasa_pinjaman,
                'shr'     => (int) $r->total_shr,
                'shu'     => (int) $r->shu_diterima,
            ])->all();
            $info = $tersimpan->first();
        } else {
            $baris = Shu::hitung($tahun);
            $info = null;
        }

        $total = Shu::total($baris);
        $tahunBerjalan = $tahun === now()->year;
        $daftarTahun = range(now()->year, 2020);

        return view('shu.index', compact('tahun', 'daftarTahun', 'baris', 'total', 'terkunci', 'info', 'tahunBerjalan'));
    }

    // ===== Simpan dan kunci hasil satu tahun =====
    public function simpan(Request $request)
    {
        $tahun = $this->tahunDipilih($request);
        $pelaku = auth()->user();

        $hasil = DB::transaction(function () use ($tahun, $pelaku) {
            if (ShuTahunan::where('tahun', $tahun)->lockForUpdate()->exists()) {
                return 'sudah';
            }

            $baris = Shu::hitung($tahun);
            if (! $baris) {
                return 'kosong';
            }

            $sekarang = now();
            ShuTahunan::insert(array_map(fn ($b) => [
                'user_id'             => $b['user_id'],
                'nama_anggota'        => $b['nama'],
                'tahun'               => $tahun,
                'total_sim_wajib'     => $b['wajib'],
                'total_jasa_pinjaman' => $b['jasa'],
                'total_shr'           => $b['shr'],
                'shu_diterima'        => $b['shu'],
                'dihitung_oleh'       => $pelaku->nama_lengkap,
                'created_at'          => $sekarang,
                'updated_at'          => $sekarang,
            ], $baris));

            return count($baris);
        });

        if ($hasil === 'sudah') {
            return redirect()->route('admin.shu.index', ['tahun' => $tahun])
                ->with('error', "SHU tahun {$tahun} sudah pernah disimpan.");
        }
        if ($hasil === 'kosong') {
            return redirect()->route('admin.shu.index', ['tahun' => $tahun])
                ->with('error', "Belum ada simpanan wajib, SHR, atau pembayaran pinjaman di tahun {$tahun}, jadi belum ada yang bisa disimpan.");
        }

        return redirect()->route('admin.shu.index', ['tahun' => $tahun])
            ->with('sukses', "SHU tahun {$tahun} tersimpan untuk {$hasil} anggota dan sekarang terkunci.");
    }

    // ===== Buka kunci (khusus SuperAdmin): hapus hasil tersimpan supaya bisa dihitung ulang =====
    public function buka(Request $request, int $tahun)
    {
        abort_if($tahun < 2020 || $tahun > now()->year, 404);

        $jumlah = ShuTahunan::where('tahun', $tahun)->delete();

        return redirect()->route('admin.shu.index', ['tahun' => $tahun])
            ->with('sukses', $jumlah
                ? "Hasil SHU tahun {$tahun} dihapus. Sekarang dihitung ulang dari data terbaru."
                : "Tidak ada hasil tersimpan untuk tahun {$tahun}.");
    }
}