<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Hitungan jadwal cicilan, denda, dan pembagian pembayaran.
 * Semua fungsi di sini murni hitungan (tidak menyentuh database).
 *
 * Satu "baris" cicilan berbentuk array dengan kunci:
 *   jatuh_tempo, jumlah, pokok_bagian, dibayar, denda, denda_dibayar, bulan_denda
 */
class Angsuran
{
    // Menambah bulan tanpa "meluber": 31 Jan + 1 bulan = 28/29 Feb
    public static function tambahBulan(DateTimeInterface $tanggal, int $bulan): DateTimeImmutable
    {
        $d = DateTimeImmutable::createFromInterface($tanggal);

        $tahun = (int) $d->format('Y');
        $bln   = (int) $d->format('n');
        $hari  = (int) $d->format('j');

        $total = $tahun * 12 + ($bln - 1) + $bulan;
        $ty = intdiv($total, 12);
        $tm = $total % 12 + 1;

        $hariMaks = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $ty, $tm)))->format('t');

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $ty, $tm, min($hari, $hariMaks)));
    }

    // Jadwal yang dibuat saat dana dicairkan. Cicilan pertama jatuh tempo 1 bulan setelah pencairan.
    // Pinjaman Sebrakan hanya punya satu tagihan, jatuh tempo = pencairan + lama pinjaman.
    public static function buatJadwal(
        string $jenis,
        int $nominal,
        int $tenor,
        int $totalBayar,
        ?int $cicilan,
        DateTimeInterface $tanggalCair
    ): array {
        if ($jenis === 'sebrakan') {
            return [[
                'ke'           => 1,
                'jatuh_tempo'  => self::tambahBulan($tanggalCair, $tenor)->format('Y-m-d'),
                'jumlah'       => $totalBayar,
                'pokok_bagian' => $nominal,
            ]];
        }

        $cicilan  = (int) $cicilan;
        $terakhir = $totalBayar - $cicilan * ($tenor - 1); // cicilan terakhir menyesuaikan sisa
        $pokokDasar = intdiv($nominal, $tenor);

        $baris = [];
        for ($i = 1; $i <= $tenor; $i++) {
            $akhir = $i === $tenor;

            $baris[] = [
                'ke'           => $i,
                'jatuh_tempo'  => self::tambahBulan($tanggalCair, $i)->format('Y-m-d'),
                'jumlah'       => $akhir ? $terakhir : $cicilan,
                'pokok_bagian' => $akhir ? $nominal - $pokokDasar * ($tenor - 1) : $pokokDasar,
            ];
        }

        return $baris;
    }

    // Berapa bulan sudah terlambat. Lewat 1 hari saja sudah dihitung 1 bulan,
    // lewat 1 bulan 1 hari dihitung 2 bulan, dan seterusnya.
    public static function bulanTerlambat(DateTimeInterface $tempo, DateTimeInterface $per): int
    {
        $perStr = $per->format('Y-m-d');
        $batas  = $tempo->format('Y-m-d');
        $bulan  = 0;

        while (strcmp($batas, $perStr) < 0 && $bulan < 600) {
            $bulan++;
            $batas = self::tambahBulan($tempo, $bulan)->format('Y-m-d');
        }

        return $bulan;
    }

    // Denda baru pada satu cicilan: persen x sisa pokok yang belum dibayar x bulan baru terlambat
    // Hasil: [bulan baru yang dihitung, nominal denda baru]
    public static function dendaBaru(array $c, DateTimeInterface $per, float $persen): array
    {
        $sisa = $c['jumlah'] - $c['dibayar'];
        if ($sisa <= 0 || $c['jumlah'] <= 0) {
            return [0, 0];
        }

        $baru = self::bulanTerlambat($c['jatuh_tempo'], $per) - $c['bulan_denda'];
        if ($baru <= 0) {
            return [0, 0];
        }

        $sisaPokok = $c['pokok_bagian'] * $sisa / $c['jumlah'];

        return [$baru, (int) round($sisaPokok * $persen / 100 * $baru)];
    }

    // Menambahkan denda yang sudah timbul sampai tanggal $per pada setiap baris
    public static function akrual(array $baris, DateTimeInterface $per, float $persen): array
    {
        foreach ($baris as $i => $c) {
            [$bulanBaru, $nominal] = self::dendaBaru($c, $per, $persen);

            $baris[$i]['denda']       += $nominal;
            $baris[$i]['bulan_denda'] += $bulanBaru;
        }

        return $baris;
    }

    // Ringkasan tagihan per tanggal tertentu (tidak menyimpan apa pun)
    public static function ringkas(array $baris, DateTimeInterface $per, float $persen): array
    {
        $baris = self::akrual($baris, $per, $persen);
        $perStr = $per->format('Y-m-d');

        $tagihan = 0;
        $denda   = 0;

        foreach ($baris as $i => $c) {
            $sisaTagihan = max($c['jumlah'] - $c['dibayar'], 0);
            $sisaDenda   = max($c['denda'] - $c['denda_dibayar'], 0);

            $baris[$i]['sisa_tagihan'] = $sisaTagihan;
            $baris[$i]['sisa_denda']   = $sisaDenda;
            $baris[$i]['terlambat']    = $sisaTagihan > 0 && strcmp($c['jatuh_tempo']->format('Y-m-d'), $perStr) < 0;
            $baris[$i]['lunas']        = $sisaTagihan === 0 && $sisaDenda === 0;

            $tagihan += $sisaTagihan;
            $denda   += $sisaDenda;
        }

        return ['baris' => $baris, 'tagihan' => $tagihan, 'denda' => $denda, 'total' => $tagihan + $denda];
    }

    // Membagi uang yang dibayar: denda dulu (yang paling lama), lalu tagihan cicilan (yang paling lama)
    public static function alokasi(array $baris, int $uang): array
    {
        $sisa = $uang;
        $untukDenda = 0;
        $untukTagihan = 0;

        foreach ($baris as $i => $c) {
            $d = min($sisa, max($c['denda'] - $c['denda_dibayar'], 0));
            $baris[$i]['denda_dibayar'] += $d;
            $sisa -= $d;
            $untukDenda += $d;
        }

        foreach ($baris as $i => $c) {
            $t = min($sisa, max($c['jumlah'] - $c['dibayar'], 0));
            $baris[$i]['dibayar'] += $t;
            $sisa -= $t;
            $untukTagihan += $t;
        }

        return [
            'baris'         => $baris,
            'untuk_denda'   => $untukDenda,
            'untuk_tagihan' => $untukTagihan,
            'sisa_uang'     => $sisa,
        ];
    }

    // Satu baris dianggap lunas kalau tagihan dan dendanya sudah terbayar semua
    public static function barisLunas(array $c): bool
    {
        return $c['dibayar'] >= $c['jumlah'] && $c['denda_dibayar'] >= $c['denda'];
    }
}
 