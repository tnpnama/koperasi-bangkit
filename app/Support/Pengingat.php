<?php

namespace App\Support;

use App\Models\PinjamanCair;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use Carbon\Carbon;

/**
 * Pengingat WhatsApp: siapa yang perlu diingatkan, isi pesannya, dan tautan wa.me.
 *
 * Sistem tidak mengirim pesan sendiri. Tombol "Kirim" membuka WhatsApp dengan nomor dan
 * pesan yang sudah terisi, lalu Admin tinggal menekan kirim di WhatsApp.
 *
 * Yang diingatkan (bulan berjalan):
 *   - cicilan pinjaman yang jatuh tempo sampai akhir bulan ini atau sudah lewat, ditambah denda
 *   - simpanan wajib bulan ini yang sudah dicatat "belum" di Input Simpanan Bulanan
 */
class Pengingat
{
    // Tanda yang bisa dipakai di template: tanda => keterangan
    public const TANDA = [
        '{nama}'     => 'Nama anggota',
        '{koperasi}' => 'Nama koperasi',
        '{bulan}'    => 'Bulan dan tahun, misalnya November 2026',
        '{rincian}'  => 'Daftar tagihan (cicilan, denda, simpanan wajib) beserta totalnya',
        '{cicilan}'  => 'Jumlah cicilan pinjaman',
        '{denda}'    => 'Jumlah denda',
        '{wajib}'    => 'Jumlah simpanan wajib yang belum dibayar',
        '{total}'    => 'Total semua tagihan',
    ];

    // =====================================================
    //  HITUNGAN MURNI (tidak menyentuh database)
    // =====================================================

    public static function rp(int $n): string
    {
        return 'Rp ' . number_format($n, 0, ',', '.');
    }

    // 0857..., +62 857..., 62857..., 857... semuanya menjadi 62857...  (null kalau tidak masuk akal)
    public static function nomorWa(string $hp): ?string
    {
        $d = preg_replace('/\D+/', '', $hp);
        if ($d === null || $d === '') {
            return null;
        }

        if (str_starts_with($d, '62')) {
            // "+62 0857..." salah ketik yang sering terjadi
            if (str_starts_with(substr($d, 2), '0')) {
                $d = '62' . substr($d, 3);
            }
        } elseif (str_starts_with($d, '0')) {
            $d = '62' . substr($d, 1);
        } elseif (str_starts_with($d, '8')) {
            $d = '62' . $d;
        } else {
            return null;
        }

        return (strlen($d) >= 10 && strlen($d) <= 15) ? $d : null;
    }

    // Daftar tagihan yang bukan nol, satu baris tiap jenis, ditutup baris total
    public static function rincian(int $cicilan, int $denda, int $wajib, string $bulanTeks): string
    {
        $baris = [];
        if ($cicilan > 0) {
            $baris[] = '- Cicilan pinjaman: ' . self::rp($cicilan);
        }
        if ($denda > 0) {
            $baris[] = '- Denda keterlambatan: ' . self::rp($denda);
        }
        if ($wajib > 0) {
            $baris[] = '- Simpanan wajib ' . $bulanTeks . ': ' . self::rp($wajib);
        }
        $baris[] = 'Total: ' . self::rp($cicilan + $denda + $wajib);

        return implode("\n", $baris);
    }

    // Mengisi tanda di template. $item dari gabung(). Tanda yang tidak dikenal dibiarkan apa adanya.
    public static function isiPesan(string $template, array $item, string $bulanTeks, string $koperasi): string
    {
        $isi = strtr(str_replace(["\r\n", "\r"], "\n", $template), [
            '{nama}'     => $item['nama'],
            '{koperasi}' => $koperasi,
            '{bulan}'    => $bulanTeks,
            '{rincian}'  => self::rincian($item['cicilan'], $item['denda'], $item['wajib'], $bulanTeks),
            '{cicilan}'  => self::rp($item['cicilan']),
            '{denda}'    => self::rp($item['denda']),
            '{wajib}'    => self::rp($item['wajib']),
            '{total}'    => self::rp($item['total']),
        ]);

        return trim($isi);
    }

    public static function tautan(string $nomor, string $pesan): string
    {
        return 'https://wa.me/' . $nomor . '?text=' . rawurlencode($pesan);
    }

    // Menggabungkan tagihan cicilan dan simpanan wajib per anggota.
    //   $cicilan : [id => ['jumlah' => .., 'denda' => .., 'terlambat' => bool, 'pinjaman' => n]]
    //   $wajib   : [id => nominal]
    //   $pengguna: [id => ['nama' => .., 'no_hp' => ..]]  (hanya anggota yang boleh diingatkan)
    // Hasil: yang terlambat dulu, lalu urut nama.
    public static function gabung(array $cicilan, array $wajib, array $pengguna): array
    {
        $hasil = [];

        foreach ($pengguna as $id => $u) {
            $c = $cicilan[$id] ?? ['jumlah' => 0, 'denda' => 0, 'terlambat' => false, 'pinjaman' => 0];
            $w = (int) ($wajib[$id] ?? 0);
            $total = (int) $c['jumlah'] + (int) $c['denda'] + $w;

            if ($total <= 0) {
                continue;
            }

            $hasil[] = [
                'user_id'   => $id,
                'nama'      => $u['nama'],
                'no_hp'     => $u['no_hp'],
                'nomor_wa'  => self::nomorWa($u['no_hp']),
                'cicilan'   => (int) $c['jumlah'],
                'denda'     => (int) $c['denda'],
                'wajib'     => $w,
                'total'     => $total,
                'terlambat' => (bool) $c['terlambat'],
                'pinjaman'  => (int) $c['pinjaman'],
            ];
        }

        usort($hasil, function ($a, $b) {
            if ($a['terlambat'] !== $b['terlambat']) {
                return $a['terlambat'] ? -1 : 1;
            }

            return strcasecmp($a['nama'], $b['nama']);
        });

        return $hasil;
    }

    // =====================================================
    //  MEMBACA DARI DATABASE
    // =====================================================

    // Siapa saja yang perlu diingatkan pada tanggal $hari
    public static function daftar(Carbon $hari): array
    {
        $akhirBulan = $hari->copy()->endOfMonth()->format('Y-m-d');
        $persenDenda = Penagihan::persenDenda();

        $cicilan = [];
        $pinjaman = PinjamanCair::where('status', 'aktif')->with('cicilan')->get();

        foreach ($pinjaman as $p) {
            $r = Angsuran::ringkas(Penagihan::barisDari($p->cicilan->sortBy('ke')), $hari, $persenDenda);

            $jumlah = 0;
            $terlambat = false;
            foreach ($r['baris'] as $b) {
                if ($b['sisa_tagihan'] > 0 && strcmp($b['jatuh_tempo']->format('Y-m-d'), $akhirBulan) <= 0) {
                    $jumlah += $b['sisa_tagihan'];
                }
                if ($b['terlambat']) {
                    $terlambat = true;
                }
            }

            if ($jumlah + $r['denda'] <= 0) {
                continue;
            }

            $cicilan[$p->user_id] ??= ['jumlah' => 0, 'denda' => 0, 'terlambat' => false, 'pinjaman' => 0];
            $cicilan[$p->user_id]['jumlah'] += $jumlah;
            $cicilan[$p->user_id]['denda'] += $r['denda'];
            $cicilan[$p->user_id]['terlambat'] = $cicilan[$p->user_id]['terlambat'] || $terlambat;
            $cicilan[$p->user_id]['pinjaman']++;
        }

        // Simpanan wajib bulan ini yang dicatat "belum"
        $wajib = TransaksiSimpanan::where('jenis', 'wajib')->where('status', 'belum')
            ->where('bulan', $hari->month)->where('tahun', $hari->year)
            ->pluck('nominal', 'user_id')->map(fn ($n) => (int) $n)->all();

        $ids = array_unique(array_merge(array_keys($cicilan), array_keys($wajib)));
        $pengguna = [];
        foreach (User::where('role', 'anggota')->where('status', 'aktif')->whereIn('id', $ids)->get(['id', 'nama_lengkap', 'no_hp']) as $u) {
            $pengguna[$u->id] = ['nama' => $u->nama_lengkap, 'no_hp' => (string) $u->no_hp];
        }

        return self::gabung($cicilan, $wajib, $pengguna);
    }
}