<?php

namespace App\Support;

use App\Models\PembayaranPinjaman;
use App\Models\ShuTahunan;
use App\Models\TransaksiDana;
use App\Models\PenarikanSimpanan;
use App\Models\PinjamanCair;
use App\Models\TransaksiSimpanan;
use Carbon\Carbon;

/**
 * Riwayat keluar-masuk dana koperasi (semacam buku kas).
 *
 * Tidak ada tabel baru. Semuanya dibaca dari catatan yang sudah ada:
 *   masuk  : setoran simpanan (lunas) dan pembayaran pinjaman
 *   keluar : penarikan simpanan dan pencairan pinjaman
 * Rumus kasnya sama dengan Neraca:
 *   kas = modal awal + setoran - penarikan + pembayaran pinjaman - pinjaman dicairkan
 *
 * Satu "entri" adalah array dengan kunci:
 *   tanggal (Y-m-d), urut, arah (masuk/keluar), kategori, nama, ket, via, jumlah, url
 *   ditambah pokok, jasa, denda khusus untuk kategori bayar_pinjaman.
 */
class Keuangan
{
    // kode => [nama tampil, arah]
    public const KATEGORI = [
        'setor_pokok'    => ['Simpanan Pokok', 'masuk'],
        'setor_wajib'    => ['Simpanan Wajib', 'masuk'],
        'setor_shr'      => ['SHR', 'masuk'],
        'setor_sukarela' => ['Simpanan Lainnya', 'masuk'],
        'bayar_pinjaman' => ['Pembayaran Pinjaman', 'masuk'],
        'masuk_lain'     => ['Pemasukan Lain', 'masuk'],
        'cair_pinjaman'  => ['Pencairan Pinjaman', 'keluar'],
        'biaya'          => ['Biaya Operasional', 'keluar'],
        'bagi_shu'       => ['Pembagian SHU', 'keluar'],
        'tarik_pokok'    => ['Tarik Simpanan Pokok', 'keluar'],
        'tarik_wajib'    => ['Tarik Simpanan Wajib', 'keluar'],
        'tarik_shr'      => ['Tarik SHR', 'keluar'],
        'tarik_sukarela' => ['Tarik Simpanan Lainnya', 'keluar'],
    ];

    // =====================================================
    //  HITUNGAN MURNI (tidak menyentuh database)
    // =====================================================

    // Membagi satu pembayaran menjadi pokok, jasa, dan denda.
    // Pokok diperkirakan menurut perbandingan pokok : total tagihan pinjaman itu (sama dengan Neraca).
    public static function pecahPembayaran(int $jumlah, int $untukDenda, int $untukTagihan, int $nominalPinjaman, int $totalBayarPinjaman): array
    {
        $pokok = $totalBayarPinjaman > 0
            ? (int) round($untukTagihan * $nominalPinjaman / $totalBayarPinjaman)
            : 0;

        return ['pokok' => $pokok, 'jasa' => $jumlah - $untukDenda - $pokok, 'denda' => $untukDenda];
    }

    // Jumlah per kategori, total masuk/keluar, dan rincian pembayaran pinjaman
    public static function ringkasan(array $entri): array
    {
        $per = array_fill_keys(array_keys(self::KATEGORI), 0);
        $masuk = 0;
        $keluar = 0;
        $pokok = 0;
        $jasa = 0;
        $denda = 0;

        foreach ($entri as $e) {
            $per[$e['kategori']] += $e['jumlah'];

            if ($e['arah'] === 'masuk') {
                $masuk += $e['jumlah'];
            } else {
                $keluar += $e['jumlah'];
            }

            if ($e['kategori'] === 'bayar_pinjaman') {
                $pokok += $e['pokok'];
                $jasa += $e['jasa'];
                $denda += $e['denda'];
            }
        }

        return compact('per', 'masuk', 'keluar', 'pokok', 'jasa', 'denda');
    }

    // Setoran bulanan (Wajib dan SHR) digabung per jenis jadi satu baris, supaya daftar tidak panjang
    public static function kelompokkan(array $entri, string $periodeTeks, ?string $urlBulanan): array
    {
        $hasil = [];
        $gabung = [];

        foreach ($entri as $e) {
            if (! in_array($e['kategori'], ['setor_wajib', 'setor_shr'], true)) {
                $hasil[] = $e;
                continue;
            }

            $k = $e['kategori'];
            if (! isset($gabung[$k])) {
                $gabung[$k] = [
                    'tanggal'  => $e['tanggal'],
                    'urut'     => $e['tanggal'] . '1' . sprintf('%010d', 0),
                    'arah'     => 'masuk',
                    'kategori' => $k,
                    'nama'     => '',
                    'ket'      => 'Setoran ' . self::KATEGORI[$k][0] . ' ' . $periodeTeks,
                    'via'      => null,
                    'jumlah'   => 0,
                    'url'      => $urlBulanan,
                    'banyak'   => 0,
                ];
            }

            $gabung[$k]['jumlah'] += $e['jumlah'];
            $gabung[$k]['banyak']++;
        }

        foreach ($gabung as $g) {
            $g['nama'] = $g['banyak'] . ' anggota';
            $hasil[] = $g;
        }

        return $hasil;
    }

    public static function saring(array $entri, ?string $arah, ?string $kategori, string $cari): array
    {
        return array_values(array_filter($entri, function ($e) use ($arah, $kategori, $cari) {
            if ($arah && $e['arah'] !== $arah) {
                return false;
            }
            if ($kategori && $e['kategori'] !== $kategori) {
                return false;
            }
            if ($cari !== '' && mb_stripos($e['nama'] . ' ' . $e['ket'], $cari) === false) {
                return false;
            }

            return true;
        }));
    }

    // Urutan waktu, dari yang paling awal
    public static function urutkan(array $entri): array
    {
        usort($entri, fn ($a, $b) => strcmp($a['urut'], $b['urut']));

        return $entri;
    }

    // =====================================================
    //  MEMBACA DARI DATABASE
    // =====================================================

    // Kas koperasi sampai tanggal itu (Y-m-d). Aturannya sama dengan Neraca:
    // setoran dihitung menurut periode (bulan-tahun), penarikan/pembayaran/pencairan menurut tanggal.
    public static function kasSampai(string $sampai): int
    {
        $periode = (int) substr($sampai, 0, 4) * 100 + (int) substr($sampai, 5, 2);

        $setoran = (int) TransaksiSimpanan::where('status', 'lunas')
            ->whereRaw('(tahun * 100 + bulan) <= ?', [$periode])->sum('nominal');
        $tarik = (int) PenarikanSimpanan::whereDate('tanggal', '<=', $sampai)->sum('nominal');
        $bayar = (int) PembayaranPinjaman::whereDate('tanggal', '<=', $sampai)->sum('jumlah');
        $cair  = (int) PinjamanCair::whereDate('tanggal_cair', '<=', $sampai)->sum('nominal');

        return (int) config('pinjaman.modal_awal') + $setoran - $tarik + $bayar - $cair
            + self::danaLainSampai($sampai, 'masuk') - self::danaLainSampai($sampai, 'keluar') - self::shuDibagikanSampai($sampai);
    }

    // Jumlah pemasukan lain atau biaya (yang tidak dibatalkan) sampai tanggal itu
    public static function danaLainSampai(string $sampai, string $arah): int
    {
        return (int) TransaksiDana::whereNull('dibatalkan_pada')->where('arah', $arah)
            ->whereDate('tanggal', '<=', $sampai)->sum('jumlah');
    }

    // SHU yang sudah dibagikan sampai tanggal itu
    public static function shuDibagikanSampai(string $sampai): int
    {
        return (int) ShuTahunan::where('status_bagi', 'dibagikan')
            ->whereDate('tanggal_bagi', '<=', $sampai)->sum('shu_diterima');
    }

    // Semua uang masuk dan keluar pada satu bulan, satu entri per catatan (belum diurutkan)
    public static function entri(int $bulan, int $tahun): array
    {
        $awal = Carbon::create($tahun, $bulan, 1);
        $dari = $awal->toDateString();
        $sampai = $awal->copy()->endOfMonth()->toDateString();
        $periode = $tahun * 100 + $bulan;

        $sumber = Penagihan::SUMBER;
        $metode = Penagihan::METODE_CAIR;
        $hasil = [];

        // Setoran simpanan. Wajib dan SHR dicatat per bulan, jadi tanggalnya akhir bulan periode (sama seperti di Riwayat).
        $setoran = TransaksiSimpanan::where('status', 'lunas')
            ->whereRaw('(tahun * 100 + bulan) = ?', [$periode])
            ->orderBy('id')->get();

        foreach ($setoran as $t) {
            $bulanan = in_array($t->jenis, ['wajib', 'shr'], true);
            $tanggal = $bulanan ? $sampai : ($t->tanggal ? $t->tanggal->toDateString() : $dari);
            $kode = 'setor_' . $t->jenis;

            $hasil[] = [
                'tanggal'  => $tanggal,
                'urut'     => $tanggal . '1' . sprintf('%010d', $t->id),
                'arah'     => 'masuk',
                'kategori' => $kode,
                'nama'     => $t->nama_anggota,
                'ket'      => $t->keterangan ?: self::KATEGORI[$kode][0],
                'via'      => null,
                'jumlah'   => (int) $t->nominal,
                'url'      => route('admin.simpanan-data.show', $t->user_id),
            ];
        }

        // Pembayaran pinjaman
        $pembayaran = PembayaranPinjaman::with('pinjaman:id,nominal,total_bayar')
            ->whereBetween('tanggal', [$dari, $sampai])
            ->orderBy('id')->get();

        foreach ($pembayaran as $b) {
            $tanggal = $b->tanggal->toDateString();
            $pecah = self::pecahPembayaran(
                (int) $b->jumlah, (int) $b->untuk_denda, (int) $b->untuk_tagihan,
                (int) ($b->pinjaman->nominal ?? 0), (int) ($b->pinjaman->total_bayar ?? 0)
            );

            $hasil[] = [
                'tanggal'  => $tanggal,
                'urut'     => $tanggal . '2' . sprintf('%010d', $b->id),
                'arah'     => 'masuk',
                'kategori' => 'bayar_pinjaman',
                'nama'     => $b->nama_anggota,
                'ket'      => 'Cicilan ' . Pinjaman::rp((int) $b->untuk_tagihan)
                    . ($b->untuk_denda > 0 ? ' + denda ' . Pinjaman::rp((int) $b->untuk_denda) : '')
                    . ($b->keterangan ? ' — ' . $b->keterangan : ''),
                'via'      => $sumber[$b->sumber] ?? $b->sumber,
                'jumlah'   => (int) $b->jumlah,
                'url'      => route('admin.pinjaman.show', $b->pinjaman_id),
                'pokok'    => $pecah['pokok'],
                'jasa'     => $pecah['jasa'],
                'denda'    => $pecah['denda'],
            ];
        }

        // Pencairan pinjaman
        foreach (PinjamanCair::whereBetween('tanggal_cair', [$dari, $sampai])->orderBy('id')->get() as $p) {
            $tanggal = $p->tanggal_cair->toDateString();

            $hasil[] = [
                'tanggal'  => $tanggal,
                'urut'     => $tanggal . '3' . sprintf('%010d', $p->id),
                'arah'     => 'keluar',
                'kategori' => 'cair_pinjaman',
                'nama'     => $p->nama_anggota,
                'ket'      => 'Pinjaman ' . $p->labelJenis() . ($p->catatan ? ' — ' . $p->catatan : ''),
                'via'      => $metode[$p->metode_cair] ?? $p->metode_cair,
                'jumlah'   => (int) $p->nominal,
                'url'      => route('admin.pinjaman.show', $p->id),
            ];
        }

        // Penarikan simpanan
        foreach (PenarikanSimpanan::whereBetween('tanggal', [$dari, $sampai])->orderBy('id')->get() as $p) {
            $tanggal = $p->tanggal->toDateString();
            $kode = 'tarik_' . $p->jenis;

            $hasil[] = [
                'tanggal'  => $tanggal,
                'urut'     => $tanggal . '4' . sprintf('%010d', $p->id),
                'arah'     => 'keluar',
                'kategori' => $kode,
                'nama'     => $p->nama_anggota,
                'ket'      => $p->keterangan ?: self::KATEGORI[$kode][0],
                'via'      => null,
                'jumlah'   => (int) $p->nominal,
                'url'      => route('admin.simpanan-data.show', $p->user_id),
            ];
        }

        // Biaya operasional dan pemasukan lain
        foreach (TransaksiDana::whereNull('dibatalkan_pada')->whereBetween('tanggal', [$dari, $sampai])->orderBy('id')->get() as $d) {
            $tanggal = $d->tanggal->toDateString();
            $masuk = $d->arah === 'masuk';

            $hasil[] = [
                'tanggal'  => $tanggal,
                'urut'     => $tanggal . '5' . sprintf('%010d', $d->id),
                'arah'     => $d->arah,
                'kategori' => $masuk ? 'masuk_lain' : 'biaya',
                'nama'     => '',
                'ket'      => $d->kategori_nama . ': ' . $d->keterangan,
                'via'      => null,
                'jumlah'   => (int) $d->jumlah,
                'url'      => route('admin.neraca.dana-lain', ['bulan' => (int) $d->tanggal->format('n'), 'tahun' => (int) $d->tanggal->format('Y')]),
            ];
        }

        // Pembagian SHU
        foreach (ShuTahunan::where('status_bagi', 'dibagikan')->whereBetween('tanggal_bagi', [$dari, $sampai])->orderBy('id')->get() as $r) {
            $tanggal = substr((string) $r->tanggal_bagi, 0, 10);

            $hasil[] = [
                'tanggal'  => $tanggal,
                'urut'     => $tanggal . '6' . sprintf('%010d', $r->id),
                'arah'     => 'keluar',
                'kategori' => 'bagi_shu',
                'nama'     => $r->nama_anggota,
                'ket'      => 'SHU ' . ($r->periode_id ? 'periode' : 'tahun') . ' ' . $r->tahun,
                'via'      => null,
                'jumlah'   => (int) $r->shu_diterima,
                'url'      => route('admin.shu.index', ['periode' => $r->periode_id]),
            ];
        }

        return $hasil;
    }
}