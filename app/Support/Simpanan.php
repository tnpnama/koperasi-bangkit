<?php

namespace App\Support;

use App\Models\PenarikanSimpanan;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use Carbon\Carbon;

class Simpanan
{
    public const JENIS = ['pokok', 'wajib', 'shr', 'sukarela'];

    // Saldo semua anggota sekaligus: [user_id => ['pokok' => .., 'wajib' => .., ...]]
    public static function saldoSemua(?int $sampaiPeriode = null, ?string $sampaiTanggal = null): array
    {
        $qMasuk = TransaksiSimpanan::where('status', 'lunas');
        if ($sampaiPeriode) {
            $qMasuk->whereRaw('(tahun * 100 + bulan) <= ?', [$sampaiPeriode]);
        }
        $masuk = $qMasuk->selectRaw('user_id, jenis, SUM(nominal) as total')
            ->groupBy('user_id', 'jenis')->get();

        $qKeluar = PenarikanSimpanan::query();
        if ($sampaiTanggal) {
            $qKeluar->whereDate('tanggal', '<=', $sampaiTanggal);
        }
        $keluar = $qKeluar->selectRaw('user_id, jenis, SUM(nominal) as total')
            ->groupBy('user_id', 'jenis')->get();

        $kosong = array_fill_keys(self::JENIS, 0);
        $saldo = [];

        foreach ($masuk as $r) {
            $saldo[$r->user_id] ??= $kosong;
            $saldo[$r->user_id][$r->jenis] += (int) $r->total;
        }
        foreach ($keluar as $r) {
            $saldo[$r->user_id] ??= $kosong;
            $saldo[$r->user_id][$r->jenis] -= (int) $r->total;
        }

        return $saldo;
    }

    // Daftar anggota untuk kotak pencarian (nama, NIP, dan saldonya)
    public static function daftarPilihan(bool $termasukNonaktif = false): array
    {
        $saldo = self::saldoSemua();
        $kosong = array_fill_keys(self::JENIS, 0);

        $query = User::where('role', 'anggota');
        if (! $termasukNonaktif) {
            $query->where('status', 'aktif');
        }

        return $query->orderBy('nama_lengkap')->get()->map(function ($a) use ($saldo, $kosong) {
            $s = $saldo[$a->id] ?? $kosong;
            $s['total'] = array_sum($s);

            return [
                'id'    => $a->id,
                'nama'  => $a->nama_lengkap,
                'nip'   => $a->nip ?: '',
                'aktif' => $a->status === 'aktif',
                'saldo' => $s,
            ];
        })->values()->all();
    }

    // Transaksi terbaru milik satu anggota (setoran lunas + penarikan), untuk dashboard anggota
    public static function riwayat(User $anggota, int $batas = 5): array
    {
        $label = config('koperasi.jenis_simpanan');
        $namaBulan = config('koperasi.nama_bulan');
        $hasil = [];

        $setoran = TransaksiSimpanan::where('user_id', $anggota->id)
            ->where('status', 'lunas')->get();

        foreach ($setoran as $t) {
            $bulanan = in_array($t->jenis, ['wajib', 'shr'], true);
            $acuan = $bulanan
                ? Carbon::create($t->tahun, $t->bulan, 1)->endOfMonth()
                : ($t->tanggal ?? Carbon::create($t->tahun, $t->bulan, 1));

            $hasil[] = [
                'urut'    => $acuan->format('Y-m-d') . sprintf('%010d', $t->id),
                'judul'   => $label[$t->jenis],
                'waktu'   => $bulanan ? $namaBulan[$t->bulan] . ' ' . $t->tahun : $acuan->format('d/m/Y'),
                'nominal' => (int) $t->nominal,
                'tanda'   => '+',
            ];
        }

        foreach (PenarikanSimpanan::where('user_id', $anggota->id)->get() as $p) {
            $hasil[] = [
                'urut'    => $p->tanggal->format('Y-m-d') . sprintf('%010d', $p->id),
                'judul'   => 'Penarikan ' . $label[$p->jenis],
                'waktu'   => $p->tanggal->format('d/m/Y'),
                'nominal' => (int) $p->nominal,
                'tanda'   => '-',
            ];
        }

        usort($hasil, fn ($a, $b) => strcmp($b['urut'], $a['urut']));

        return array_slice($hasil, 0, $batas);
    }

    // Menyingkat angka besar agar muat di kartu: 25300000 -> "Rp 25,3 jt"
    public static function ringkas(int $n): string
    {
        if ($n >= 1000000000) {
            return 'Rp ' . rtrim(rtrim(number_format($n / 1000000000, 1, ',', '.'), '0'), ',') . ' M';
        }
        if ($n >= 1000000) {
            return 'Rp ' . rtrim(rtrim(number_format($n / 1000000, 1, ',', '.'), '0'), ',') . ' jt';
        }

        return 'Rp ' . number_format($n, 0, ',', '.');
    }
}