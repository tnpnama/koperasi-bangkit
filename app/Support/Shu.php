<?php

namespace App\Support;

use App\Models\PembayaranPinjaman;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use Carbon\Carbon;

/**
 * Perhitungan SHU (Sisa Hasil Usaha) per anggota, setahun sekali.
 *
 * Rumus dari bendahara:
 *   SHU = (simpanan wajib x 35%) + (jasa pinjaman x 25%) + (SHR x 20%)
 *
 * Yang dihitung hanya catatan pada tahun yang dipilih:
 *   wajib, SHR : setoran lunas pada tahun itu
 *   jasa       : jasa + denda dari pembayaran pinjaman pada tahun itu
 *                (bagian pokoknya diperkirakan dengan cara yang sama seperti di Neraca)
 */
class Shu
{
    // Persentase bawaan. Yang dipakai sehari-hari diambil dari Konfigurasi Sistem (lihat persen()).
    public const PERSEN_WAJIB = 35;
    public const PERSEN_JASA = 25;
    public const PERSEN_SHR = 20;

    // Persentase yang berlaku sekarang: 'wajib' | 'jasa' | 'shr'
    public static function persen(string $jenis): float
    {
        return (float) config('koperasi.shu.' . $jenis, constant('self::PERSEN_' . strtoupper($jenis)));
    }

    public static function persenSekarang(): array
    {
        return ['wajib' => self::persen('wajib'), 'jasa' => self::persen('jasa'), 'shr' => self::persen('shr')];
    }

    // =====================================================
    //  HITUNGAN MURNI (tidak menyentuh database)
    // =====================================================

    // SHU satu anggota, dibulatkan ke rupiah terdekat
    public static function shuAnggota(int $wajib, int $jasa, int $shr, ?array $persen = null): int
    {
        $p = $persen ?? self::persenSekarang();
        $n = $wajib * $p['wajib'] + $jasa * $p['jasa'] + $shr * $p['shr'];

        return (int) round($n / 100);
    }

    // Jasa + denda dalam satu pembayaran = jumlah dibayar dikurangi perkiraan bagian pokok
    public static function jasaPembayaran(int $jumlah, int $untukDenda, int $untukTagihan, int $nominalPinjaman, int $totalBayarPinjaman): int
    {
        $p = Keuangan::pecahPembayaran($jumlah, $untukDenda, $untukTagihan, $nominalPinjaman, $totalBayarPinjaman);

        return $p['jasa'] + $p['denda'];
    }

    // Menyusun baris hasil dari tiga peta [id anggota => jumlah]. $nama = [id => [nama, status]].
    // Anggota yang ketiganya nol tidak dimasukkan. Urut nama A-Z.
    public static function susun(array $wajib, array $jasa, array $shr, array $nama, ?array $persen = null): array
    {
        $ids = array_unique(array_merge(array_keys($wajib), array_keys($jasa), array_keys($shr)));
        $baris = [];

        foreach ($ids as $id) {
            $w = (int) ($wajib[$id] ?? 0);
            $j = (int) ($jasa[$id] ?? 0);
            $s = (int) ($shr[$id] ?? 0);

            if ($w + $j + $s === 0) {
                continue;
            }

            $baris[] = [
                'user_id' => $id,
                'nama'    => $nama[$id][0] ?? ('Anggota #' . $id),
                'status'  => $nama[$id][1] ?? 'aktif',
                'wajib'   => $w,
                'jasa'    => $j,
                'shr'     => $s,
                'shu'     => self::shuAnggota($w, $j, $s, $persen),
            ];
        }

        usort($baris, fn ($a, $b) => strcasecmp($a['nama'], $b['nama']));

        return $baris;
    }

    public static function total(array $baris): array
    {
        return [
            'anggota' => count($baris),
            'wajib'   => array_sum(array_column($baris, 'wajib')),
            'jasa'    => array_sum(array_column($baris, 'jasa')),
            'shr'     => array_sum(array_column($baris, 'shr')),
            'shu'     => array_sum(array_column($baris, 'shu')),
        ];
    }

    // =====================================================
    //  MEMBACA DARI DATABASE
    // =====================================================

    // Hasil hitungan langsung untuk satu periode (belum disimpan).
    //   wajib, SHR : setoran lunas pada bulan-bulan dalam periode
    //   jasa       : jasa + denda dari pembayaran pinjaman yang tanggalnya dalam periode
    // $selesai kosong = sampai hari ini.
    public static function hitungPeriode(Carbon $mulai, ?Carbon $selesai, ?array $persen = null): array
    {
        $selesai ??= now()->endOfMonth();
        $dari = $mulai->copy()->startOfMonth();
        $kodeDari = $dari->year * 100 + $dari->month;
        $kodeSampai = $selesai->year * 100 + $selesai->month;

        $simpanan = TransaksiSimpanan::where('status', 'lunas')
            ->whereRaw('(tahun * 100 + bulan) BETWEEN ? AND ?', [$kodeDari, $kodeSampai])
            ->whereIn('jenis', ['wajib', 'shr'])
            ->selectRaw('user_id, jenis, SUM(nominal) as total')
            ->groupBy('user_id', 'jenis')
            ->get();

        $wajib = [];
        $shr = [];
        foreach ($simpanan as $r) {
            if ($r->jenis === 'wajib') {
                $wajib[$r->user_id] = (int) $r->total;
            } else {
                $shr[$r->user_id] = (int) $r->total;
            }
        }

        $jasa = [];
        $pembayaran = PembayaranPinjaman::with('pinjaman:id,nominal,total_bayar')
            ->whereBetween('tanggal', [$dari->toDateString(), $selesai->toDateString()])->get();

        foreach ($pembayaran as $b) {
            $jasa[$b->user_id] = ($jasa[$b->user_id] ?? 0) + self::jasaPembayaran(
                (int) $b->jumlah, (int) $b->untuk_denda, (int) $b->untuk_tagihan,
                (int) ($b->pinjaman->nominal ?? 0), (int) ($b->pinjaman->total_bayar ?? 0)
            );
        }

        $ids = array_unique(array_merge(array_keys($wajib), array_keys($jasa), array_keys($shr)));
        $nama = [];
        foreach (User::whereIn('id', $ids)->get(['id', 'nama_lengkap', 'status']) as $u) {
            $nama[$u->id] = [$u->nama_lengkap, $u->status];
        }

        return self::susun($wajib, $jasa, $shr, $nama, $persen);
    }

    // Cara lama (satu tahun kalender), masih dipakai laporan lama sebagai cadangan
    public static function hitung(int $tahun): array
    {
        return self::hitungPeriode(Carbon::create($tahun, 1, 1), Carbon::create($tahun, 12, 31));
    }

    // Saldo SHR seorang anggota saat ini (batas pengembalian SHR)
    public static function saldoShr(int $userId): int
    {
        return (int) (Simpanan::saldoSemua()[$userId]['shr'] ?? 0);
    }
}
