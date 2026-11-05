<?php

namespace App\Support;

use App\Models\PinjamanCair;
use App\Models\ShuTahunan;
use App\Models\User;
use Carbon\Carbon;

/**
 * Isi laporan untuk dicetak (PDF lewat browser) dan diunduh (Excel/CSV).
 *
 * Setiap laporan adalah array dengan bentuk yang sama, jadi satu tampilan cetak dan satu
 * pembuat CSV melayani semua laporan:
 *
 *   judul, periode, orientasi (portrait|landscape), catatan (daftar kalimat),
 *   tabel: daftar tabel, masing-masing berisi
 *       judul (boleh kosong),
 *       kolom  : [[nama kolom, tipe], ...]   tipe: teks | rp | tgl
 *       baris  : [[nilai, nilai, ...], ...]
 *       jumlah : baris penutup (atau null)
 */
class Laporan
{
    // =====================================================
    //  FORMAT (murni)
    // =====================================================

    public static function rp(int $n): string
    {
        return ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
    }

    // Nilai sel untuk tampilan cetak
    public static function tampil(mixed $nilai, string $tipe): string
    {
        if ($nilai === null || $nilai === '') {
            return '';
        }

        return match ($tipe) {
            'rp'    => self::rp((int) $nilai),
            'tgl'   => self::tglSel($nilai),
            default => (string) $nilai,
        };
    }

    // Tanggal Y-m-d menjadi d/m/Y. Isi lain (misalnya tulisan "Total") dibiarkan.
    private static function tglSel(mixed $nilai): string
    {
        $s = (string) $nilai;

        return preg_match('/^\d{4}-\d{2}-\d{2}/', $s) ? date('d/m/Y', strtotime(substr($s, 0, 10))) : $s;
    }

    // Nilai sel untuk CSV: angka tetap angka polos supaya bisa dijumlahkan di Excel
    private static function selCsv(mixed $nilai, string $tipe): string
    {
        if ($nilai === null || $nilai === '') {
            return '';
        }

        if ($tipe === 'rp') {
            return (string) (int) $nilai;
        }
        if ($tipe === 'tgl') {
            return self::tglSel($nilai);
        }

        $s = (string) $nilai;
        // Teks yang diawali = + - @ bisa dianggap rumus oleh Excel, jadi diberi tanda petik di depan
        if ($s !== '' && str_contains('=+-@', $s[0]) && ! is_numeric($s)) {
            $s = "'" . $s;
        }

        return $s;
    }

    private static function garisCsv(array $sel): string
    {
        return implode(';', array_map(function ($s) {
            $s = (string) $s;

            return preg_match('/[;"\r\n]/', $s) ? '"' . str_replace('"', '""', $s) . '"' : $s;
        }, $sel));
    }

    // Seluruh laporan menjadi teks CSV (pemisah titik koma, cocok untuk Excel Indonesia)
    public static function csv(array $lap, string $koperasi): string
    {
        $garis = [
            self::garisCsv([$koperasi]),
            self::garisCsv([$lap['judul']]),
            self::garisCsv([$lap['periode']]),
        ];

        foreach ($lap['tabel'] as $t) {
            $garis[] = '';
            if (! empty($t['judul'])) {
                $garis[] = self::garisCsv([$t['judul']]);
            }
            $garis[] = self::garisCsv(array_column($t['kolom'], 0));

            foreach (array_merge($t['baris'], $t['jumlah'] ? [$t['jumlah']] : []) as $b) {
                $sel = [];
                foreach ($t['kolom'] as $i => $k) {
                    $sel[] = self::selCsv($b[$i] ?? null, $k[1]);
                }
                $garis[] = self::garisCsv($sel);
            }
        }

        foreach ($lap['catatan'] ?? [] as $c) {
            $garis[] = '';
            $garis[] = self::garisCsv([$c]);
        }

        return implode("\r\n", $garis) . "\r\n";
    }

    // "Neraca November 2026" -> "neraca-november-2026"
    public static function namaBerkas(string $judul, string $periode): string
    {
        $s = strtolower(trim($judul . ' ' . $periode));
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);

        return trim((string) $s, '-') ?: 'laporan';
    }

    // =====================================================
    //  MENYUSUN LAPORAN (murni)
    // =====================================================

    public static function susunNeraca(array $perJenis, array $labelJenis, int $modal, int $jasaDiterima, int $kas, int $piutang, string $periode): array
    {
        $aktiva = [['Kas', $kas], ['Piutang pinjaman anggota', $piutang]];
        $totalAktiva = $kas + $piutang;

        $pasiva = [];
        foreach ($perJenis as $j => $n) {
            $pasiva[] = [$labelJenis[$j] ?? $j, $n];
        }
        $pasiva[] = ['Modal awal koperasi', $modal];
        $pasiva[] = ['SHU berjalan (jasa dan denda diterima, belum dibagi)', $jasaDiterima];
        $totalPasiva = array_sum($perJenis) + $modal + $jasaDiterima;

        return [
            'judul'      => 'Neraca Koperasi',
            'periode'    => $periode,
            'orientasi'  => 'portrait',
            'tabel'      => [
                ['judul' => 'Aktiva', 'kolom' => [['Keterangan', 'teks'], ['Jumlah', 'rp']], 'baris' => $aktiva, 'jumlah' => ['Total Aktiva', $totalAktiva]],
                ['judul' => 'Pasiva', 'kolom' => [['Keterangan', 'teks'], ['Jumlah', 'rp']], 'baris' => $pasiva, 'jumlah' => ['Total Pasiva', $totalPasiva]],
            ],
            'catatan'    => [
                $totalAktiva === $totalPasiva
                    ? 'Neraca seimbang: Total Aktiva sama dengan Total Pasiva.'
                    : 'Perhatian: Total Aktiva dan Total Pasiva berbeda ' . self::rp(abs($totalAktiva - $totalPasiva)) . '. Periksa catatan transaksi.',
                'Pembagian jasa dan pokok pada cicilan adalah perkiraan menurut perbandingan pokok terhadap total tagihan pinjaman.',
            ],
        ];
    }

    // $entri: hasil Keuangan::urutkan(...). Saldo berjalan dihitung dari saldo awal.
    public static function susunBukuKas(array $entri, int $saldoAwal, string $periode, string $tanggalAwal): array
    {
        $saldo = $saldoAwal;
        $masuk = 0;
        $keluar = 0;

        $baris = [[$tanggalAwal, 'Saldo awal', '', null, null, $saldoAwal]];
        foreach ($entri as $e) {
            $nama = trim($e['nama'] . ($e['nama'] !== '' && $e['ket'] !== '' ? ' - ' : '') . $e['ket']);
            $m = $e['arah'] === 'masuk' ? $e['jumlah'] : null;
            $k = $e['arah'] === 'keluar' ? $e['jumlah'] : null;
            $saldo += ($m ?? 0) - ($k ?? 0);
            $masuk += $m ?? 0;
            $keluar += $k ?? 0;

            $baris[] = [$e['tanggal'], Keuangan::KATEGORI[$e['kategori']][0], $nama, $m, $k, $saldo];
        }

        return [
            'judul'     => 'Buku Kas Koperasi',
            'periode'   => $periode,
            'orientasi' => 'landscape',
            'tabel'     => [[
                'judul'  => '',
                'kolom'  => [['Tanggal', 'tgl'], ['Jenis', 'teks'], ['Keterangan', 'teks'], ['Masuk', 'rp'], ['Keluar', 'rp'], ['Saldo', 'rp']],
                'baris'  => $baris,
                'jumlah' => ['Total', '', '', $masuk, $keluar, $saldo],
            ]],
            'catatan'   => ['Setoran Simpanan Wajib dan SHR dalam satu bulan digabung per jenis. Rinciannya per anggota ada di menu Neraca Keuangan, tab Riwayat Dana.'],
        ];
    }

    // $baris: [[nama, pokok, wajib, shr, sukarela], ...] sudah urut nama
    public static function susunSimpanan(array $baris, string $periode): array
    {
        $isi = [];
        $jml = [0, 0, 0, 0, 0];
        foreach ($baris as $i => $b) {
            $total = $b[1] + $b[2] + $b[3] + $b[4];
            $isi[] = [$i + 1, $b[0], $b[1], $b[2], $b[3], $b[4], $total];
            for ($k = 0; $k < 4; $k++) {
                $jml[$k] += $b[$k + 1];
            }
        }

        return [
            'judul'     => 'Laporan Simpanan Anggota',
            'periode'   => $periode,
            'orientasi' => 'landscape',
            'tabel'     => [[
                'judul'  => '',
                'kolom'  => [['No', 'teks'], ['Nama', 'teks'], ['Pokok', 'rp'], ['Wajib', 'rp'], ['SHR', 'rp'], ['Lainnya', 'rp'], ['Total', 'rp']],
                'baris'  => $isi,
                'jumlah' => ['', 'Total', $jml[0], $jml[1], $jml[2], $jml[3], array_sum($jml)],
            ]],
            'catatan'   => ['Saldo = setoran lunas dikurangi penarikan. Laporan ini berisi data pribadi anggota, hanya untuk pengurus.'],
        ];
    }

    // $baris: [[nama, jenis, tglCair, pokok, totalTagihan, dibayar, sisaTagihan, denda, tempoBerikut, status], ...]
    public static function susunPiutang(array $baris, string $periode): array
    {
        $isi = [];
        $jml = [0, 0, 0, 0, 0];
        foreach ($baris as $i => $b) {
            $isi[] = array_merge([$i + 1], $b);
            $jml[0] += $b[3];
            $jml[1] += $b[4];
            $jml[2] += $b[5];
            $jml[3] += $b[6];
            $jml[4] += $b[7];
        }

        return [
            'judul'     => 'Laporan Piutang Pinjaman Anggota',
            'periode'   => $periode,
            'orientasi' => 'landscape',
            'tabel'     => [[
                'judul'  => '',
                'kolom'  => [['No', 'teks'], ['Nama', 'teks'], ['Jenis', 'teks'], ['Tgl Cair', 'tgl'], ['Pokok', 'rp'], ['Total Tagihan', 'rp'],
                             ['Sudah Dibayar', 'rp'], ['Sisa Tagihan', 'rp'], ['Denda', 'rp'], ['Jatuh Tempo Berikut', 'tgl'], ['Status', 'teks']],
                'baris'  => $isi,
                'jumlah' => ['', 'Total', '', '', $jml[0], $jml[1], $jml[2], $jml[3], $jml[4], '', ''],
            ]],
            'catatan'   => ['Hanya pinjaman yang masih aktif. Sisa tagihan dan denda dihitung per tanggal cetak. Laporan ini berisi data pribadi anggota, hanya untuk pengurus.'],
        ];
    }

    // $baris dari Shu::hitung / ShuTahunan: [['nama','wajib','jasa','shr','shu'], ...]
    public static function susunShu(array $baris, int $tahun, bool $resmi): array
    {
        $isi = [];
        foreach ($baris as $i => $b) {
            $isi[] = [$i + 1, $b['nama'], $b['wajib'], $b['jasa'], $b['shr'], $b['shu']];
        }
        $t = Shu::total($baris);

        return [
            'judul'     => 'Laporan SHU Tahun ' . $tahun,
            'periode'   => $resmi ? 'Hasil resmi tersimpan' : 'Hitungan sementara, belum disimpan',
            'orientasi' => 'portrait',
            'tabel'     => [[
                'judul'  => '',
                'kolom'  => [['No', 'teks'], ['Nama', 'teks'], ['Simpanan Wajib', 'rp'], ['Jasa Pinjaman', 'rp'], ['SHR', 'rp'], ['SHU Diterima', 'rp']],
                'baris'  => $isi,
                'jumlah' => ['', 'Total', $t['wajib'], $t['jasa'], $t['shr'], $t['shu']],
            ]],
            'catatan'   => [
                'SHU = (Simpanan Wajib x ' . Shu::PERSEN_WAJIB . '%) + (Jasa Pinjaman x ' . Shu::PERSEN_JASA . '%) + (SHR x ' . Shu::PERSEN_SHR . '%), dihitung dari catatan tahun ' . $tahun . '.',
            ],
        ];
    }

    // =====================================================
    //  MEMBACA DARI DATABASE
    // =====================================================

    // 5 November 2026 (nama bulan dari config, tidak tergantung bahasa server)
    public static function tglTeks(Carbon $t): string
    {
        return $t->day . ' ' . config('koperasi.nama_bulan')[$t->month] . ' ' . $t->year;
    }

    public static function neraca(int $bulan, int $tahun): array
    {
        $namaBulan = config('koperasi.nama_bulan');
        $periodeIni = $bulan === now()->month && $tahun === now()->year;
        $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth();
        $sampai = ($periodeIni ? today() : $akhirBulan)->toDateString();

        $perJenis = array_fill_keys(Simpanan::JENIS, 0);
        foreach (Simpanan::saldoSemua($tahun * 100 + $bulan, $sampai) as $saldo) {
            foreach (Simpanan::JENIS as $j) {
                $perJenis[$j] += $saldo[$j];
            }
        }

        $modal = (int) config('pinjaman.modal_awal');
        $dicairkan = (int) PinjamanCair::whereDate('tanggal_cair', '<=', $sampai)->sum('nominal');

        $masuk = 0;
        $pokokKembali = 0;
        $pembayaran = \App\Models\PembayaranPinjaman::with('pinjaman:id,nominal,total_bayar')
            ->whereDate('tanggal', '<=', $sampai)->get();

        foreach ($pembayaran as $b) {
            $masuk += (int) $b->jumlah;
            $p = $b->pinjaman;
            if ($p && $p->total_bayar > 0) {
                $pokokKembali += (int) round($b->untuk_tagihan * $p->nominal / $p->total_bayar);
            }
        }

        $jasaDiterima = $masuk - $pokokKembali;
        $kas = array_sum($perJenis) + $modal + $masuk - $dicairkan;
        $piutang = $dicairkan - $pokokKembali;

        $periode = 'Per ' . self::tglTeks(Carbon::parse($sampai));

        return self::susunNeraca($perJenis, config('koperasi.jenis_simpanan'), $modal, $jasaDiterima, $kas, $piutang, $periode);
    }

    public static function bukuKas(int $bulan, int $tahun): array
    {
        $namaBulan = config('koperasi.nama_bulan');
        $awal = Carbon::create($tahun, $bulan, 1);

        $entri = Keuangan::entri($bulan, $tahun);
        $entri = Keuangan::urutkan(Keuangan::kelompokkan(
            $entri,
            $namaBulan[$bulan] . ' ' . $tahun,
            route('admin.simpanan-bulanan.index', ['bulan' => $bulan, 'tahun' => $tahun])
        ));

        $saldoAwal = Keuangan::kasSampai($awal->copy()->subDay()->toDateString());

        return self::susunBukuKas($entri, $saldoAwal, $namaBulan[$bulan] . ' ' . $tahun, $awal->toDateString());
    }

    public static function simpanan(): array
    {
        $saldo = Simpanan::saldoSemua();
        $baris = [];

        foreach (User::where('role', 'anggota')->orderBy('nama_lengkap')->get() as $u) {
            $s = $saldo[$u->id] ?? array_fill_keys(Simpanan::JENIS, 0);
            $total = array_sum($s);

            // Anggota nonaktif yang sudah tidak punya saldo tidak perlu muncul
            if ($u->status !== 'aktif' && $total === 0) {
                continue;
            }

            $baris[] = [$u->nama_lengkap . ($u->status !== 'aktif' ? ' (nonaktif)' : ''), $s['pokok'], $s['wajib'], $s['shr'], $s['sukarela']];
        }

        return self::susunSimpanan($baris, 'Per ' . self::tglTeks(today()));
    }

    public static function piutang(): array
    {
        $hari = today();
        $baris = [];

        $pinjaman = PinjamanCair::where('status', 'aktif')->with('cicilan')->orderBy('nama_anggota')->get();
        foreach ($pinjaman as $p) {
            $r = Angsuran::ringkas(Penagihan::barisDari($p->cicilan->sortBy('ke')), $hari, Penagihan::persenDenda());

            $tempo = null;
            $telat = false;
            foreach ($r['baris'] as $b) {
                if ($tempo === null && $b['sisa_tagihan'] > 0) {
                    $tempo = $b['jatuh_tempo']->format('Y-m-d');
                }
                $telat = $telat || $b['terlambat'];
            }

            $baris[] = [
                $p->nama_anggota, $p->labelJenis(), $p->tanggal_cair->format('Y-m-d'),
                (int) $p->nominal, (int) $p->total_bayar, $p->totalDibayar(), $r['tagihan'], $r['denda'],
                $tempo, $telat ? 'Terlambat' : 'Aktif',
            ];
        }

        return self::susunPiutang($baris, 'Per ' . self::tglTeks($hari));
    }

    public static function shu(int $tahun): array
    {
        $tersimpan = ShuTahunan::where('tahun', $tahun)->orderBy('nama_anggota')->get();

        if ($tersimpan->isNotEmpty()) {
            $baris = $tersimpan->map(fn ($r) => [
                'nama' => $r->nama_anggota, 'wajib' => (int) $r->total_sim_wajib, 'jasa' => (int) $r->total_jasa_pinjaman,
                'shr' => (int) $r->total_shr, 'shu' => (int) $r->shu_diterima,
            ])->all();

            return self::susunShu($baris, $tahun, true);
        }

        return self::susunShu(Shu::hitung($tahun), $tahun, false);
    }
}