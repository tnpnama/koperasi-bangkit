<?php

namespace App\Http\Controllers;

use App\Models\PengajuanLog;
use App\Models\PengajuanPinjaman;
use App\Models\User;
use App\Support\Pinjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengajuanAnggotaController extends Controller
{
    // ===== Simulasi (tidak menyimpan apa pun) =====
    public function simulasi(Request $request)
    {
        $hasil  = null;
        $jadwal = [];
        $galat  = [];

        if ($request->filled('nominal') || $request->filled('tenor')) {
            $jenis   = $request->input('jenis');
            $nominal = Pinjaman::angka($request->input('nominal'));
            $tenor   = Pinjaman::angka($request->input('tenor'));

            $galat = Pinjaman::cek($jenis, $nominal, $tenor);

            if (! $galat) {
                $hasil = Pinjaman::hitung($jenis, $nominal, $tenor) + compact('jenis', 'nominal', 'tenor');

                if ($jenis === 'bulanan') {
                    $jadwal = Pinjaman::jadwal($hasil['total'], $tenor, $hasil['cicilan'], $hasil['terakhir'], now());
                }
            }
        }

        return view('pinjaman.simulasi', compact('hasil', 'jadwal', 'galat'));
    }

    // ===== Form pengajuan =====
    public function ajukan()
    {
        $terkunci = [];
        foreach (Pinjaman::JENIS as $jenis) {
            if ($alasan = Pinjaman::alasanTerkunci(auth()->id(), $jenis)) {
                $terkunci[$jenis] = $alasan;
            }
        }

        return view('pinjaman.ajukan', compact('terkunci'));
    }

    public function simpan(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'keterangan.max' => 'Keperluan maksimal 255 huruf.',
        ]);

        $jenis   = $request->input('jenis');
        $nominal = Pinjaman::angka($request->input('nominal'));
        $tenor   = Pinjaman::angka($request->input('tenor'));

        $galat = Pinjaman::cek($jenis, $nominal, $tenor);
        if ($galat) {
            return back()->withInput()->withErrors(['pinjaman' => $galat]);
        }

        try {
            DB::transaction(function () use ($user, $jenis, $nominal, $tenor, $request) {
                // Kunci baris akun supaya klik ganda tidak membuat dua pengajuan
                User::whereKey($user->id)->lockForUpdate()->firstOrFail();

                if ($alasan = Pinjaman::alasanTerkunci($user->id, $jenis)) {
                    throw new \RuntimeException($alasan);
                }

                $h = Pinjaman::hitung($jenis, $nominal, $tenor);

                $pengajuan = PengajuanPinjaman::create([
                    'user_id'           => $user->id,
                    'nama_anggota'      => $user->nama_lengkap,
                    'jenis'             => $jenis,
                    'nominal'           => $nominal,
                    'tenor'             => $tenor,
                    'jasa_total'        => $h['jasa'],
                    'total_bayar'       => $h['total'],
                    'cicilan_per_bulan' => $h['cicilan'],
                    'status'            => 'menunggu_review',
                    'keterangan'        => trim((string) $request->input('keterangan')) ?: null,
                ]);

                PengajuanLog::catat(
                    $pengajuan->id,
                    'Pengajuan dibuat',
                    'Pinjaman ' . ucfirst($jenis) . ' ' . Pinjaman::rp($nominal) . ', ' . $tenor . ' bulan.'
                );
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('anggota.pengajuan.index')
            ->with('sukses', 'Pengajuan berhasil dikirim. Pengurus akan meninjaunya, dan Anda bisa memantau statusnya di halaman ini.');
    }

    // ===== Pengajuan Saya =====
    public function index()
    {
        $daftar = PengajuanPinjaman::with('riwayat')
            ->where('user_id', auth()->id())
            ->orderByDesc('id')
            ->get();

        return view('pinjaman.saya', compact('daftar'));
    }

    public function batal(PengajuanPinjaman $pengajuan)
    {
        abort_if($pengajuan->user_id !== auth()->id(), 404);

        try {
            DB::transaction(function () use ($pengajuan) {
                $p = PengajuanPinjaman::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

                if (! in_array($p->status, ['menunggu_review', 'antrean'], true)) {
                    throw new \RuntimeException('Pengajuan ini sudah tidak bisa dibatalkan karena sudah diproses pengurus.');
                }

                $p->status = 'dibatalkan';
                $p->nomor_antrean = null;
                $p->save();

                PengajuanLog::catat($p->id, 'Pengajuan dibatalkan', 'Dibatalkan oleh anggota.');
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('sukses', 'Pengajuan berhasil dibatalkan.');
    }
}