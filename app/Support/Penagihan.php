<?php

namespace App\Support;

use App\Models\Cicilan;
use App\Models\PembayaranPinjaman;
use App\Models\PengajuanLog;
use App\Models\PengajuanPinjaman;
use App\Models\PinjamanCair;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Bagian yang menyimpan ke database: pencairan dana dan pembayaran cicilan.
 * Hitungannya sendiri ada di App\Support\Angsuran.
 */
class Penagihan
{
    public const SUMBER = [
        'potong_gaji' => 'Potong gaji',
        'tunai'       => 'Tunai',
        'transfer'    => 'Transfer',
    ];

    public const METODE_CAIR = [
        'tunai'    => 'Tunai',
        'transfer' => 'Transfer',
    ];

    public static function persenDenda(): float
    {
        return (float) config('pinjaman.denda_persen', config('pinjaman.jasa_persen'));
    }

    // Mengubah baris cicilan dari database menjadi array untuk dihitung
    public static function barisDari(Collection $cicilan): array
    {
        return $cicilan->map(fn (Cicilan $c) => [
            'jatuh_tempo'   => $c->jatuh_tempo,
            'jumlah'        => (int) $c->jumlah,
            'pokok_bagian'  => (int) $c->pokok_bagian,
            'dibayar'       => (int) $c->dibayar,
            'denda'         => (int) $c->denda,
            'denda_dibayar' => (int) $c->denda_dibayar,
            'bulan_denda'   => (int) $c->bulan_denda,
        ])->values()->all();
    }

    // Tanggal paling awal yang boleh dipakai untuk mencatat pembayaran pinjaman ini
    public static function tanggalMinimal(PinjamanCair $p): Carbon
    {
        $min = Carbon::parse($p->tanggal_cair)->startOfDay();

        $terakhir = $p->pembayaran()->max('tanggal');
        if ($terakhir) {
            $t = Carbon::parse($terakhir)->startOfDay();
            if ($t->gt($min)) {
                $min = $t;
            }
        }

        return $min;
    }

    // ===== Rincian tagihan per tanggal (tidak menyimpan apa pun) =====
    public static function pratinjau(PinjamanCair $p, Carbon $per): array
    {
        $cicilan = $p->cicilan()->orderBy('ke')->get();
        $r = Angsuran::ringkas(self::barisDari($cicilan), $per, self::persenDenda());

        $berikut = null;
        foreach ($r['baris'] as $i => $b) {
            if ($b['sisa_tagihan'] > 0) {
                $berikut = $i;
                break;
            }
        }

        // Anjuran: untuk Bulanan = tagihan bulan berjalan + semua denda. Sebrakan = semuanya.
        $anjuran = $r['denda'];
        if ($p->jenis === 'sebrakan') {
            $anjuran = $r['total'];
        } elseif ($berikut !== null) {
            $anjuran += $r['baris'][$berikut]['sisa_tagihan'];
        }

        return [
            'baris'            => $r['baris'],
            'tagihan'          => $r['tagihan'],
            'denda'            => $r['denda'],
            'total'            => $r['total'],
            'anjuran'          => $anjuran,
            'sisa_cicilan'     => count(array_filter($r['baris'], fn ($b) => $b['sisa_tagihan'] > 0)),
            'tempo_berikut'    => $berikut !== null ? $r['baris'][$berikut]['jatuh_tempo']->format('d/m/Y') : null,
            'terlambat'        => (bool) count(array_filter($r['baris'], fn ($b) => $b['terlambat'])),
            'tanggal_minimal'  => self::tanggalMinimal($p)->toDateString(),
        ];
    }

    // ===== Mencatat pembayaran =====
    public static function bayar(PinjamanCair $pinjaman, int $uang, string $tanggal, string $sumber, ?string $keterangan): array
    {
        return DB::transaction(function () use ($pinjaman, $uang, $tanggal, $sumber, $keterangan) {
            // Kunci data pinjaman agar dua pembayaran tidak tercatat bersamaan
            $p = PinjamanCair::whereKey($pinjaman->id)->lockForUpdate()->firstOrFail();

            if ($p->status !== 'aktif') {
                throw new RuntimeException('Pinjaman ini sudah lunas, tidak ada tagihan lagi.');
            }

            $per = Carbon::parse($tanggal)->startOfDay();

            if ($per->gt(today())) {
                throw new RuntimeException('Tanggal pembayaran tidak boleh di masa depan.');
            }

            $min = self::tanggalMinimal($p);
            if ($per->lt($min)) {
                throw new RuntimeException('Tanggal pembayaran tidak boleh lebih awal dari ' . $min->format('d/m/Y')
                    . ' (tanggal pencairan atau pembayaran terakhir pinjaman ini).');
            }

            $cicilan = $p->cicilan()->orderBy('ke')->lockForUpdate()->get();
            $baris = Angsuran::akrual(self::barisDari($cicilan), $per, self::persenDenda());

            $tagihan = 0;
            $denda = 0;
            foreach ($baris as $b) {
                $tagihan += max($b['jumlah'] - $b['dibayar'], 0);
                $denda   += max($b['denda'] - $b['denda_dibayar'], 0);
            }

            if ($uang < 1) {
                throw new RuntimeException('Jumlah pembayaran minimal Rp 1.');
            }
            if ($uang > $tagihan + $denda) {
                throw new RuntimeException('Jumlah pembayaran melebihi total tagihan per tanggal itu ('
                    . Pinjaman::rp($tagihan + $denda) . ', termasuk denda ' . Pinjaman::rp($denda) . ').');
            }

            $hasil = Angsuran::alokasi($baris, $uang);

            $semuaLunas = true;
            foreach ($cicilan as $i => $c) {
                $b = $hasil['baris'][$i];

                $c->denda         = $b['denda'];
                $c->bulan_denda   = $b['bulan_denda'];
                $c->denda_dibayar = $b['denda_dibayar'];
                $c->dibayar       = $b['dibayar'];

                if (Angsuran::barisLunas($b)) {
                    if (! $c->tanggal_lunas) {
                        $c->tanggal_lunas = $per->toDateString();
                    }
                } else {
                    $semuaLunas = false;
                }

                $c->save();
            }

            $pelaku = auth()->user();

            $pembayaran = PembayaranPinjaman::create([
                'pinjaman_id'       => $p->id,
                'user_id'           => $p->user_id,
                'nama_anggota'      => $p->nama_anggota,
                'tanggal'           => $per->toDateString(),
                'jumlah'            => $uang,
                'untuk_denda'       => $hasil['untuk_denda'],
                'untuk_tagihan'     => $hasil['untuk_tagihan'],
                'sumber'            => array_key_exists($sumber, self::SUMBER) ? $sumber : 'potong_gaji',
                'keterangan'        => $keterangan ?: null,
                'dicatat_oleh_id'   => $pelaku->id,
                'dicatat_oleh_nama' => $pelaku->nama_lengkap,
            ]);

            $sisa = max($tagihan + $denda - $uang, 0);

            if ($semuaLunas) {
                $p->status = 'lunas';
                $p->tanggal_lunas = $per->toDateString();
                $p->save();

                PengajuanPinjaman::whereKey($p->pengajuan_id)->update(['status' => 'lunas']);
                PengajuanLog::catat($p->pengajuan_id, 'Pinjaman lunas', 'Pembayaran terakhir ' . Pinjaman::rp($uang) . ' pada ' . $per->format('d/m/Y') . '.');
            }

            return [
                'pembayaran'    => $pembayaran,
                'untuk_denda'   => $hasil['untuk_denda'],
                'untuk_tagihan' => $hasil['untuk_tagihan'],
                'lunas'         => $semuaLunas,
                'sisa'          => $sisa,
            ];
        });
    }

    // ===== Setujui & Cairkan (khusus SuperAdmin, satu langkah) =====
    // Normalnya sesuai urutan antrean. Mendahulukan yang lain wajib disertai alasan.
    public static function cairkan(PengajuanPinjaman $pengajuan, string $tanggal, string $metode, ?string $catatan, ?string $alasanPrioritas = null): PinjamanCair
    {
        return DB::transaction(function () use ($pengajuan, $tanggal, $metode, $catatan, $alasanPrioritas) {
            // Kunci seluruh antrean agar dua pencairan tidak memakai dana yang sama
            PengajuanPinjaman::where('status', 'antrean')->lockForUpdate()->get();
            $pg = PengajuanPinjaman::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();

            if ($pg->status !== 'antrean') {
                throw new RuntimeException('Pengajuan ini tidak berada di antrean (mungkin sudah diproses atau dibatalkan).');
            }

            $tersedia = Pinjaman::danaTersedia()['tersedia'];
            if ($tersedia < $pg->nominal) {
                throw new RuntimeException('Dana koperasi belum mencukupi (tersedia ' . Pinjaman::rp(max($tersedia, 0))
                    . ', diminta ' . Pinjaman::rp($pg->nominal) . '). Pengajuan tetap di antrean.');
            }

            $dilewati = Pinjaman::yangDilewati($pg);
            $alasanPrioritas = $dilewati ? trim((string) $alasanPrioritas) : '';
            if ($dilewati && $alasanPrioritas === '') {
                throw new RuntimeException('Pengajuan ini bukan giliran pertama. Isi alasan mendahulukannya.');
            }

            $cair = Carbon::parse($tanggal)->startOfDay();

            if ($cair->gt(today())) {
                throw new RuntimeException('Tanggal pencairan tidak boleh di masa depan.');
            }
            if ($cair->lt($pg->created_at->copy()->startOfDay())) {
                throw new RuntimeException('Tanggal pencairan tidak boleh lebih awal dari tanggal pengajuan (' . $pg->created_at->format('d/m/Y') . ').');
            }

            $pelaku = auth()->user();

            $pinjaman = PinjamanCair::create([
                'pengajuan_id'      => $pg->id,
                'user_id'           => $pg->user_id,
                'nama_anggota'      => $pg->nama_anggota,
                'jenis'             => $pg->jenis,
                'nominal'           => $pg->nominal,
                'tenor'             => $pg->tenor,
                'jasa_total'        => $pg->jasa_total,
                'total_bayar'       => $pg->total_bayar,
                'cicilan_per_bulan' => $pg->cicilan_per_bulan,
                'tanggal_cair'      => $cair->toDateString(),
                'metode_cair'       => array_key_exists($metode, self::METODE_CAIR) ? $metode : 'tunai',
                'status'            => 'aktif',
                'catatan'           => $catatan ?: null,
                'dicairkan_oleh_id' => $pelaku->id,
                'dicairkan_oleh_nama' => $pelaku->nama_lengkap,
            ]);

            $jadwal = Angsuran::buatJadwal(
                $pg->jenis, (int) $pg->nominal, (int) $pg->tenor,
                (int) $pg->total_bayar, $pg->cicilan_per_bulan ? (int) $pg->cicilan_per_bulan : null, $cair
            );

            foreach ($jadwal as $baris) {
                $pinjaman->cicilan()->create($baris);
            }

            $pg->status = 'cair';
            $pg->alasan_prioritas = $alasanPrioritas ?: null;
            $pg->catatan_superadmin = $catatan ?: null;
            $pg->diproses_superadmin_id = $pelaku->id;
            $pg->diproses_superadmin_nama = $pelaku->nama_lengkap;
            $pg->diproses_superadmin_pada = now();
            $pg->save();

            if ($dilewati) {
                PengajuanLog::catat($pg->id, 'Didahulukan dari antrean',
                    'Alasan: ' . $alasanPrioritas . ' Dilewati: ' . implode(', ', $dilewati) . '.');
            }

            PengajuanLog::catat(
                $pg->id,
                'Disetujui SuperAdmin & dana dicairkan',
                Pinjaman::rp($pg->nominal) . ' pada ' . $cair->format('d/m/Y') . ' (' . self::METODE_CAIR[$pinjaman->metode_cair] . ').'
                    . ($catatan ? ' Catatan: ' . $catatan : '')
            );

            return $pinjaman;
        });
    }
}
 