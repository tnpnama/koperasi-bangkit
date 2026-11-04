<?php

namespace App\Support;

use App\Models\PembayaranPinjaman;
use App\Models\PengajuanPinjaman;
use App\Models\PinjamanCair;
use Carbon\Carbon;

class Pinjaman
{
    public const JENIS = ['bulanan', 'sebrakan'];

    public static function rp(int|float $n): string
    {
        return 'Rp ' . number_format($n, 0, ',', '.');
    }

    // Mengambil angkanya saja dari isian (membuang titik, spasi, dan sebagainya)
    public static function angka(mixed $nilai): int
    {
        return (int) preg_replace('/\D+/', '', (string) $nilai);
    }

    // Lama pinjaman maksimal (bulan)
    public static function tenorMaks(string $jenis, int $nominal): int
    {
        if ($jenis === 'sebrakan') {
            return (int) config('pinjaman.sebrakan.tenor_maks');
        }

        $tingkat = config('pinjaman.bulanan.tenor_maks');
        ksort($tingkat);

        foreach ($tingkat as $batas => $maks) {
            if ($nominal <= $batas) {
                return (int) $maks;
            }
        }

        return (int) end($tingkat);
    }

    // Memeriksa isian pengajuan. Hasilnya daftar pesan kesalahan (kosong = aman)
    public static function cek(?string $jenis, int $nominal, int $tenor): array
    {
        if (! in_array($jenis, self::JENIS, true)) {
            return ['Pilih jenis pinjaman terlebih dahulu.'];
        }

        $min  = (int) config('pinjaman.min_nominal');
        $maks = (int) config('pinjaman.maks_nominal');

        if ($nominal < $min || $nominal > $maks) {
            return ['Nominal pinjaman harus antara ' . self::rp($min) . ' dan ' . self::rp($maks) . '.'];
        }

        $tenorMaks = self::tenorMaks($jenis, $nominal);
        if ($tenor < 1 || $tenor > $tenorMaks) {
            return ["Lama pinjaman harus 1 sampai {$tenorMaks} bulan untuk nominal ini."];
        }

        return [];
    }

    // Jasa = pokok x 1,5% x jumlah bulan. Cicilan bulanan = (pokok + jasa) / jumlah bulan
    public static function hitung(string $jenis, int $nominal, int $tenor): array
    {
        $persen = (float) config('pinjaman.jasa_persen');
        $jasa   = (int) round($nominal * $persen / 100 * $tenor);
        $total  = $nominal + $jasa;

        $cicilan  = null;
        $terakhir = null;

        if ($jenis === 'bulanan') {
            $cicilan  = (int) ceil($total / $tenor);
            $terakhir = $total - $cicilan * ($tenor - 1); // cicilan terakhir menyesuaikan sisa
        }

        return ['jasa' => $jasa, 'total' => $total, 'cicilan' => $cicilan, 'terakhir' => $terakhir];
    }

    // Jadwal perkiraan untuk simulasi: cicilan pertama 1 bulan setelah tanggal mulai
    public static function jadwal(int $total, int $tenor, int $cicilan, int $terakhir, Carbon $mulai): array
    {
        $baris = [];
        $sisa  = $total;

        for ($i = 1; $i <= $tenor; $i++) {
            $bayar = $i === $tenor ? $terakhir : $cicilan;
            $sisa -= $bayar;

            $baris[] = [
                'ke'    => $i,
                'tempo' => $mulai->copy()->addMonthsNoOverflow($i),
                'bayar' => $bayar,
                'sisa'  => max($sisa, 0),
            ];
        }

        return $baris;
    }

    // Kalau anggota masih punya pengajuan/pinjaman jenis ini, hasilnya tulisan alasannya
    public static function alasanTerkunci(int $userId, string $jenis): ?string
    {
        $ada = PengajuanPinjaman::where('user_id', $userId)
            ->where('jenis', $jenis)
            ->whereIn('status', config('pinjaman.status_berjalan'))
            ->orderByDesc('id')
            ->first();

        if (! $ada) {
            return null;
        }

        $nama = $jenis === 'bulanan' ? 'Bulanan' : 'Sebrakan';

        return $ada->status === 'cair'
            ? "Anda masih memiliki Pinjaman {$nama} yang belum lunas, jadi belum bisa mengajukan lagi."
            : "Anda masih memiliki pengajuan Pinjaman {$nama} yang sedang diproses, jadi belum bisa mengajukan lagi.";
    }

    // Dana koperasi yang bisa dipinjamkan saat ini (dihitung dari uang yang benar-benar ada)
    //   simpanan anggota + modal awal + pembayaran pinjaman yang sudah masuk
    //   - pinjaman yang sudah dicairkan - dana yang sudah disetujui tapi belum cair
    public static function danaTersedia(): array
    {
        $simpanan = (int) array_sum(array_map('array_sum', Simpanan::saldoSemua()));
        $modal    = (int) config('pinjaman.modal_awal');

        $dicadangkan = (int) PengajuanPinjaman::whereIn('status', ['disetujui_admin', 'disetujui_superadmin'])->sum('nominal');
        $dicairkan   = (int) PinjamanCair::sum('nominal');
        $pembayaran  = (int) PembayaranPinjaman::sum('jumlah');

        return [
            'simpanan'    => $simpanan,
            'modal'       => $modal,
            'pembayaran'  => $pembayaran,
            'dicairkan'   => $dicairkan,
            'dicadangkan' => $dicadangkan,
            'tersedia'    => $simpanan + $modal + $pembayaran - $dicairkan - $dicadangkan,
        ];
    }

    // Urutan di antrean (1 = paling depan)
    public static function posisiAntrean(PengajuanPinjaman $p): ?int
    {
        if ($p->status !== 'antrean' || ! $p->nomor_antrean) {
            return null;
        }

        return 1 + PengajuanPinjaman::where('status', 'antrean')
            ->where('nomor_antrean', '<', $p->nomor_antrean)->count();
    }

    // Kalau belum boleh disetujui, hasilnya tulisan alasannya. Kosong (null) = boleh
    public static function alasanBelumBisaDisetujui(PengajuanPinjaman $p, ?array $dana = null): ?string
    {
        $dana ??= self::danaTersedia();

        if ($dana['tersedia'] < $p->nominal) {
            return 'Dana koperasi belum mencukupi (tersedia ' . self::rp(max($dana['tersedia'], 0))
                . ', diminta ' . self::rp($p->nominal) . ').'
                . ($p->status === 'antrean' ? ' Pengajuan tetap menunggu di antrean.' : ' Silakan masukkan ke antrean.');
        }

        if ($p->status === 'menunggu_review' && PengajuanPinjaman::where('status', 'antrean')->exists()) {
            return 'Masih ada pengajuan dalam antrean yang harus didahulukan. Masukkan pengajuan ini ke antrean agar urutannya adil.';
        }

        if ($p->status === 'antrean') {
            $pertama = PengajuanPinjaman::where('status', 'antrean')->orderBy('nomor_antrean')->first();
            if ($pertama && $pertama->id !== $p->id) {
                return "Pengajuan {$pertama->nama_anggota} (antrean nomor {$pertama->nomor_antrean}) masih didahulukan.";
            }
        }

        return null;
    }
}
 