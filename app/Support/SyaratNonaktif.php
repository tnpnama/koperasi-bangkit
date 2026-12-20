<?php

namespace App\Support;

use App\Models\PengajuanPinjaman;
use App\Models\PinjamanCair;
use App\Models\TransaksiSimpanan;
use App\Models\User;

/**
 * Syarat menonaktifkan akun anggota: semua kewajiban harus sudah nol.
 * Kalau ada yang belum beres, akun tidak bisa dinonaktifkan.
 */
class SyaratNonaktif
{
    // Hasil: ['ok' => bool, 'syarat' => [['label' => ..., 'ok' => bool, 'detail' => ?string], ...]]
    public static function periksa(User $anggota): array
    {
        $syarat = [];

        // 1. Semua simpanan sudah ditarik
        $saldo = $anggota->saldoSimpanan();
        $sisa = [];
        foreach (config('koperasi.jenis_singkat') as $jenis => $nama) {
            if (($saldo[$jenis] ?? 0) !== 0) {
                $sisa[] = $nama . ' ' . Pinjaman::rp($saldo[$jenis]);
            }
        }
        $syarat[] = [
            'label'  => 'Seluruh simpanan sudah ditarik',
            'ok'     => ! $sisa,
            'detail' => $sisa ? 'Masih ada saldo: ' . implode(', ', $sisa) . '. Catat penarikannya di menu Tarik Simpanan.' : null,
        ];

        // 2. Tidak ada setoran simpanan yang belum dibayar
        $belum = TransaksiSimpanan::where('user_id', $anggota->id)->where('status', 'belum')->count();
        $syarat[] = [
            'label'  => 'Tidak ada simpanan yang belum dibayar',
            'ok'     => $belum === 0,
            'detail' => $belum ? "Ada {$belum} simpanan berstatus belum dibayar." : null,
        ];

        // 3. Semua pinjaman sudah lunas
        $pinjaman = PinjamanCair::where('user_id', $anggota->id)->where('status', 'aktif')->get();
        $syarat[] = [
            'label'  => 'Semua pinjaman sudah lunas',
            'ok'     => $pinjaman->isEmpty(),
            'detail' => $pinjaman->isEmpty() ? null
                : $pinjaman->count() . ' pinjaman belum lunas, sisa tagihan ' . Pinjaman::rp($pinjaman->sum(fn ($p) => $p->sisaTagihan())) . '.',
        ];

        // 4. Tidak ada pengajuan pinjaman yang masih diproses (yang sudah cair dihitung di syarat 3)
        $diproses = PengajuanPinjaman::where('user_id', $anggota->id)
            ->whereIn('status', array_values(array_diff(config('pinjaman.status_berjalan'), ['cair'])))
            ->count();
        $syarat[] = [
            'label'  => 'Tidak ada pengajuan pinjaman yang masih diproses',
            'ok'     => $diproses === 0,
            'detail' => $diproses ? "Ada {$diproses} pengajuan pinjaman yang belum selesai." : null,
        ];

        return ['ok' => collect($syarat)->every(fn ($s) => $s['ok']), 'syarat' => $syarat];
    }

    // Kalimat ringkas semua syarat yang belum terpenuhi (untuk pesan galat)
    public static function alasanGagal(array $hasil): string
    {
        return collect($hasil['syarat'])->where('ok', false)->map(fn ($s) => $s['detail'] ?: $s['label'])->implode(' ');
    }
}
