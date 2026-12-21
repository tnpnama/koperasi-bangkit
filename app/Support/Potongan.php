<?php

namespace App\Support;

use App\Models\PinjamanCair;
use DateTimeInterface;

/**
 * Potongan cicilan pinjaman pada Input Simpanan Bulanan.
 * Yang ditagih = cicilan yang jatuh tempo sampai akhir bulan ini + semua denda yang sudah berjalan.
 *
 * Di halaman Input Simpanan Bulanan hanya pinjaman Bulanan yang ikut dipotong (lihat semua()).
 * Pinjaman Sebrakan bisa dibayar langsung, jadi dicatat lewat menu Pembayaran Cicilan.
 */
class Potongan
{
    // Hitungan murni (tanpa database). $baris berformat sama dengan Angsuran::ringkas
    public static function hitung(array $baris, DateTimeInterface $per, DateTimeInterface $akhirBulan, float $persenDenda): array
    {
        $r = Angsuran::ringkas($baris, $per, $persenDenda);
        $batas = $akhirBulan->format('Y-m-d');

        $pokok = 0;
        $jasa = 0;

        foreach ($r['baris'] as $b) {
            if ($b['sisa_tagihan'] <= 0 || strcmp($b['jatuh_tempo']->format('Y-m-d'), $batas) > 0) {
                continue;
            }

            // Pembagian pokok dan jasa diperkirakan sesuai perbandingan dalam cicilan itu
            $bagianPokok = $b['jumlah'] > 0 ? (int) round($b['sisa_tagihan'] * $b['pokok_bagian'] / $b['jumlah']) : 0;
            $pokok += $bagianPokok;
            $jasa += $b['sisa_tagihan'] - $bagianPokok;
        }

        $denda = $r['denda'];

        return ['pokok' => $pokok, 'jasa' => $jasa, 'denda' => $denda, 'total' => $pokok + $jasa + $denda];
    }

    // Potongan satu pinjaman, per hari ini
    public static function untukPinjaman(PinjamanCair $p): array
    {
        $p->loadMissing('cicilan');
        $baris = Penagihan::barisDari($p->cicilan->sortBy('ke'));

        return self::hitung($baris, today(), today()->endOfMonth(), Penagihan::persenDenda());
    }

    // Potongan semua anggota yang punya pinjaman Bulanan aktif: [user_id => ['pokok','jasa','denda','total']]
    // Pinjaman Sebrakan tidak ikut, karena pembayarannya tidak harus lewat potong gaji.
    public static function semua(): array
    {
        $hasil = [];

        foreach (PinjamanCair::with('cicilan')->where('status', 'aktif')->where('jenis', 'bulanan')->get() as $p) {
            $h = self::untukPinjaman($p);
            $u = $p->user_id;

            if (! isset($hasil[$u])) {
                $hasil[$u] = ['pokok' => 0, 'jasa' => 0, 'denda' => 0, 'total' => 0];
            }
            foreach (['pokok', 'jasa', 'denda', 'total'] as $k) {
                $hasil[$u][$k] += $h[$k];
            }
        }

        return $hasil;
    }
}