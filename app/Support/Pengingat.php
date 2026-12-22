<?php

namespace App\Support;

use App\Models\PinjamanCair;
use App\Models\ShuTahunan;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use Carbon\Carbon;

/**
 * Pesan WhatsApp untuk anggota: siapa yang dituju, isi pesannya, dan tautan wa.me.
 *
 * Sistem tidak mengirim pesan sendiri. Tombol "Kirim" membuka WhatsApp dengan nomor dan
 * pesan yang sudah terisi, lalu Admin tinggal menekan kirim di WhatsApp.
 *
 * Tiga jenis pesan:
 *   pengingat : tagihan bulan ini (cicilan jatuh tempo atau terlambat, simpanan wajib yang "belum")
 *   shu       : rincian SHU satu tahun, dari hasil yang sudah disimpan di Hitung SHU
 *   ringkasan : saldo simpanan dan sisa pinjaman per hari ini
 */
class Pengingat
{
    public const JENIS = [
        'pengingat' => 'Pengingat Tagihan',
        'shu'       => 'Slip SHU',
        'ringkasan' => 'Ringkasan Simpanan dan Pinjaman',
    ];

    // Template bawaan sistem (dipakai tombol "Kembalikan ke bawaan"): [jenis][nama] => isi
    public const BAWAAN = [
        'pengingat' => [
            'Pengingat sopan'  => "Assalamualaikum Bapak/Ibu {nama}.\nKami dari {koperasi} mengingatkan tagihan Bapak/Ibu bulan {bulan}:\n{rincian}\n\nMohon dapat diselesaikan. Jika sudah membayar, abaikan pesan ini. Terima kasih.",
            'Singkat'          => 'Halo {nama}, tagihan koperasi bulan {bulan} sebesar {total}. Terima kasih.',
            'Sudah terlambat'  => "Assalamualaikum Bapak/Ibu {nama}.\nTagihan Bapak/Ibu di {koperasi} sudah melewati jatuh tempo:\n{rincian}\n\nMohon segera diselesaikan agar denda tidak bertambah. Jika ada kendala, silakan hubungi pengurus koperasi. Terima kasih.",
        ],
        'shu' => [
            'Slip SHU lengkap' => "Assalamualaikum Bapak/Ibu {nama}.\nBerikut rincian SHU Bapak/Ibu dari {koperasi} untuk tahun {tahun}:\n{rincian}\n\nSHU dibagikan bersamaan dengan SHR menjelang Lebaran. Terima kasih atas partisipasi Bapak/Ibu di koperasi.",
            'Slip SHU singkat' => 'Halo {nama}, SHU Anda tahun {tahun} dari {koperasi} sebesar {shu}. Terima kasih.',
        ],
        'ringkasan' => [
            'Ringkasan lengkap' => "Assalamualaikum Bapak/Ibu {nama}.\nBerikut ringkasan simpanan dan pinjaman Bapak/Ibu di {koperasi} per {tanggal}:\n{rincian}\n\nTerima kasih.",
            'Ringkasan singkat' => 'Halo {nama}, per {tanggal} total simpanan Anda {simpanan} dan sisa pinjaman {sisa_pinjaman}. Terima kasih.',
        ],
    ];

    // Tanda yang bisa dipakai di template, per jenis: tanda => keterangan
    private const TANDA = [
        'pengingat' => [
            '{nama}'     => 'Nama anggota',
            '{koperasi}' => 'Nama koperasi',
            '{bulan}'    => 'Bulan dan tahun, misalnya November 2026',
            '{rincian}'  => 'Daftar tagihan (cicilan, denda, simpanan wajib) beserta totalnya',
            '{cicilan}'  => 'Jumlah cicilan pinjaman',
            '{denda}'    => 'Jumlah denda',
            '{wajib}'    => 'Jumlah simpanan wajib yang belum dibayar',
            '{total}'    => 'Total semua tagihan',
        ],
        'shu' => [
            '{nama}'            => 'Nama anggota',
            '{koperasi}'        => 'Nama koperasi',
            '{tahun}'           => 'Tahun SHU',
            '{rincian}'         => 'Rincian perhitungan SHU beserta hasil akhirnya',
            '{simpanan_wajib}'  => 'Total simpanan wajib tahun itu',
            '{jasa_pinjaman}'   => 'Total jasa pinjaman tahun itu',
            '{shr}'             => 'Total SHR tahun itu',
            '{shu}'             => 'SHU yang diterima',
        ],
        'ringkasan' => [
            '{nama}'          => 'Nama anggota',
            '{koperasi}'      => 'Nama koperasi',
            '{tanggal}'       => 'Tanggal hari ini, misalnya 5 November 2026',
            '{rincian}'       => 'Rincian saldo simpanan dan sisa pinjaman',
            '{pokok}'         => 'Saldo Simpanan Pokok',
            '{wajib}'         => 'Saldo Simpanan Wajib',
            '{shr}'           => 'Saldo SHR',
            '{lainnya}'       => 'Saldo Simpanan Lainnya',
            '{simpanan}'      => 'Total semua simpanan',
            '{sisa_pinjaman}' => 'Sisa pinjaman termasuk denda',
        ],
    ];

    public static function tanda(string $jenis): array
    {
        return self::TANDA[$jenis] ?? self::TANDA['pengingat'];
    }

    public static function semuaTanda(): array
    {
        return self::TANDA;
    }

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

    // ----- Rincian per jenis -----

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

    public static function rincianShu(int $wajib, int $jasa, int $shr, int $shu, int $tahun): string
    {
        return implode("\n", [
            '- Simpanan wajib tahun ' . $tahun . ': ' . self::rp($wajib) . ' (' . Shu::persen('wajib') . '%)',
            '- Jasa pinjaman: ' . self::rp($jasa) . ' (' . Shu::persen('jasa') . '%)',
            '- SHR: ' . self::rp($shr) . ' (' . Shu::persen('shr') . '%)',
            'SHU yang diterima: ' . self::rp($shu),
        ]);
    }

    public static function rincianRingkasan(array $i, string $tanggal): string
    {
        $baris = ['Simpanan per ' . $tanggal . ':'];
        $baris[] = '- Pokok: ' . self::rp($i['pokok']);
        $baris[] = '- Wajib: ' . self::rp($i['wajib']);
        $baris[] = '- SHR: ' . self::rp($i['shr']);
        if ($i['sukarela'] > 0) {
            $baris[] = '- Lainnya: ' . self::rp($i['sukarela']);
        }
        $baris[] = 'Total simpanan: ' . self::rp($i['simpanan']);

        if ($i['sisa'] > 0) {
            $baris[] = 'Sisa pinjaman: ' . self::rp($i['sisa']) . ($i['denda'] > 0 ? ' (termasuk denda ' . self::rp($i['denda']) . ')' : '');
        } else {
            $baris[] = 'Tidak ada pinjaman aktif.';
        }

        return implode("\n", $baris);
    }

    // ----- Mengisi template -----

    // Peta tanda => isi untuk satu anggota. $umum: koperasi, bulan, tahun, tanggal.
    public static function peta(string $jenis, array $i, array $umum): array
    {
        $dasar = ['{nama}' => $i['nama'], '{koperasi}' => $umum['koperasi']];

        if ($jenis === 'shu') {
            return $dasar + [
                '{tahun}'          => (string) $umum['tahun'],
                '{rincian}'        => self::rincianShu($i['wajib'], $i['jasa'], $i['shr'], $i['shu'], (int) $umum['tahun']),
                '{simpanan_wajib}' => self::rp($i['wajib']),
                '{jasa_pinjaman}'  => self::rp($i['jasa']),
                '{shr}'            => self::rp($i['shr']),
                '{shu}'            => self::rp($i['shu']),
            ];
        }

        if ($jenis === 'ringkasan') {
            return $dasar + [
                '{tanggal}'       => $umum['tanggal'],
                '{rincian}'       => self::rincianRingkasan($i, $umum['tanggal']),
                '{pokok}'         => self::rp($i['pokok']),
                '{wajib}'         => self::rp($i['wajib']),
                '{shr}'           => self::rp($i['shr']),
                '{lainnya}'       => self::rp($i['sukarela']),
                '{simpanan}'      => self::rp($i['simpanan']),
                '{sisa_pinjaman}' => self::rp($i['sisa']),
            ];
        }

        return $dasar + [
            '{bulan}'   => $umum['bulan'],
            '{rincian}' => self::rincian($i['cicilan'], $i['denda'], $i['wajib'], $umum['bulan']),
            '{cicilan}' => self::rp($i['cicilan']),
            '{denda}'   => self::rp($i['denda']),
            '{wajib}'   => self::rp($i['wajib']),
            '{total}'   => self::rp($i['total']),
        ];
    }

    // Mengisi tanda di template. Tanda yang tidak dikenal dibiarkan apa adanya.
    public static function isiPesan(string $jenis, string $template, array $item, array $umum): string
    {
        $isi = strtr(str_replace(["\r\n", "\r"], "\n", $template), self::peta($jenis, $item, $umum));

        return trim($isi);
    }

    public static function tautan(string $nomor, string $pesan): string
    {
        return 'https://wa.me/' . $nomor . '?text=' . rawurlencode($pesan);
    }

    // ----- Menyusun daftar anggota -----

    // Pengingat tagihan.
    //   $cicilan : [id => ['jumlah' => .., 'denda' => .., 'terlambat' => bool, 'pinjaman' => n]]
    //   $wajib   : [id => nominal]
    //   $pengguna: [id => ['nama' => .., 'no_hp' => ..]]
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

    // Slip SHU. $baris: [['user_id','nama','wajib','jasa','shr','shu'], ...]  $noHp: [id => no hp]
    public static function susunShu(array $baris, array $noHp): array
    {
        $hasil = [];
        foreach ($baris as $b) {
            $hp = (string) ($noHp[$b['user_id']] ?? '');
            $hasil[] = [
                'user_id' => $b['user_id'], 'nama' => $b['nama'], 'no_hp' => $hp, 'nomor_wa' => self::nomorWa($hp),
                'wajib' => (int) $b['wajib'], 'jasa' => (int) $b['jasa'], 'shr' => (int) $b['shr'], 'shu' => (int) $b['shu'],
            ];
        }

        usort($hasil, fn ($a, $b) => strcasecmp($a['nama'], $b['nama']));

        return $hasil;
    }

    // Ringkasan simpanan dan pinjaman.
    //   $saldo   : [id => ['pokok' => .., 'wajib' => .., 'shr' => .., 'sukarela' => ..]]
    //   $pinjaman: [id => ['tagihan' => .., 'denda' => .., 'jumlah' => n]]
    //   $pengguna: [id => ['nama' => .., 'no_hp' => ..]]
    public static function gabungRingkasan(array $saldo, array $pinjaman, array $pengguna): array
    {
        $hasil = [];

        foreach ($pengguna as $id => $u) {
            $s = $saldo[$id] ?? ['pokok' => 0, 'wajib' => 0, 'shr' => 0, 'sukarela' => 0];
            $p = $pinjaman[$id] ?? ['tagihan' => 0, 'denda' => 0, 'jumlah' => 0];
            $simpanan = (int) $s['pokok'] + (int) $s['wajib'] + (int) $s['shr'] + (int) $s['sukarela'];
            $sisa = (int) $p['tagihan'] + (int) $p['denda'];

            if ($simpanan === 0 && $sisa === 0) {
                continue;
            }

            $hasil[] = [
                'user_id' => $id, 'nama' => $u['nama'], 'no_hp' => $u['no_hp'], 'nomor_wa' => self::nomorWa($u['no_hp']),
                'pokok' => (int) $s['pokok'], 'wajib' => (int) $s['wajib'], 'shr' => (int) $s['shr'], 'sukarela' => (int) $s['sukarela'],
                'simpanan' => $simpanan, 'tagihan' => (int) $p['tagihan'], 'denda' => (int) $p['denda'], 'sisa' => $sisa,
                'pinjaman' => (int) $p['jumlah'],
            ];
        }

        usort($hasil, fn ($a, $b) => strcasecmp($a['nama'], $b['nama']));

        return $hasil;
    }

    // =====================================================
    //  MEMBACA DARI DATABASE
    // =====================================================

    // Daftar anggota untuk satu jenis pesan
    public static function daftarUntuk(string $jenis, Carbon $hari, ?int $periodeId): array
    {
        return match ($jenis) {
            'shu'       => self::daftarShu($periodeId),
            'ringkasan' => self::daftarRingkasan($hari),
            default     => self::daftar($hari),
        };
    }

    // Slip SHU: hanya dari hasil yang sudah disimpan dan dikunci di Hitung SHU
    public static function daftarShu(?int $periodeId): array
    {
        $baris = $periodeId ? ShuTahunan::where('periode_id', $periodeId)->get() : collect();
        if ($baris->isEmpty()) {
            return [];
        }

        $noHp = User::whereIn('id', $baris->pluck('user_id'))->pluck('no_hp', 'id')->all();

        return self::susunShu($baris->map(fn ($r) => [
            'user_id' => $r->user_id, 'nama' => $r->nama_anggota, 'wajib' => $r->total_sim_wajib,
            'jasa' => $r->total_jasa_pinjaman, 'shr' => $r->total_shr, 'shu' => $r->shu_diterima,
        ])->all(), $noHp);
    }

    // Saldo simpanan semua anggota aktif dan sisa pinjaman aktifnya per hari ini
    public static function daftarRingkasan(Carbon $hari): array
    {
        $saldo = Simpanan::saldoSemua();
        $persenDenda = Penagihan::persenDenda();
        $pinjaman = [];

        foreach (PinjamanCair::where('status', 'aktif')->with('cicilan')->get() as $p) {
            $r = Angsuran::ringkas(Penagihan::barisDari($p->cicilan->sortBy('ke')), $hari, $persenDenda);

            $pinjaman[$p->user_id] ??= ['tagihan' => 0, 'denda' => 0, 'jumlah' => 0];
            $pinjaman[$p->user_id]['tagihan'] += $r['tagihan'];
            $pinjaman[$p->user_id]['denda'] += $r['denda'];
            $pinjaman[$p->user_id]['jumlah']++;
        }

        $pengguna = [];
        foreach (User::where('role', 'anggota')->where('status', 'aktif')->get(['id', 'nama_lengkap', 'no_hp']) as $u) {
            $pengguna[$u->id] = ['nama' => $u->nama_lengkap, 'no_hp' => (string) $u->no_hp];
        }

        return self::gabungRingkasan($saldo, $pinjaman, $pengguna);
    }

    // Pengingat tagihan: siapa saja yang perlu diingatkan pada tanggal $hari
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