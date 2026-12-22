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

    // $n: hasil Neraca::hitung()
    public static function susunNeraca(array $n, array $labelJenis, string $periode): array
    {
        $aktiva = [['Kas', $n['kas']], ['Piutang pinjaman anggota', $n['piutang']]];

        $pasiva = [];
        foreach ($n['perJenis'] as $j => $v) {
            $pasiva[] = [$labelJenis[$j] ?? $j, $v];
        }
        $pasiva[] = ['Modal awal koperasi', $n['modal']];
        $pasiva[] = ['SHU berjalan (jasa dan pemasukan lain, dikurangi biaya dan SHU yang sudah dibagikan)', $n['shuBerjalan']];

        return [
            'judul'      => 'Neraca Koperasi',
            'periode'    => $periode,
            'orientasi'  => 'portrait',
            'tabel'      => [
                ['judul' => 'Aktiva (Harta Koperasi)', 'kolom' => [['Keterangan', 'teks'], ['Jumlah', 'rp']], 'baris' => $aktiva, 'jumlah' => ['Total Aktiva', $n['totalAktiva']]],
                ['judul' => 'Pasiva (Sumber Dana)', 'kolom' => [['Keterangan', 'teks'], ['Jumlah', 'rp']], 'baris' => $pasiva, 'jumlah' => ['Total Pasiva', $n['totalPasiva']]],
            ],
            'peringatan' => array_values(array_filter([
                $n['totalAktiva'] === $n['totalPasiva']
                    ? null
                    : 'Total Aktiva dan Total Pasiva berbeda ' . self::rp(abs($n['totalAktiva'] - $n['totalPasiva'])) . '. Periksa catatan transaksi sebelum laporan ini dicetak.',
                'Angka dihitung dari catatan di sistem. Kecocokan dengan uang yang sebenarnya dicek lewat Cocokkan Kas di menu Neraca Keuangan.',
            ])),
            'catatan'    => [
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
            'peringatan' => ['Setoran Simpanan Wajib dan SHR dalam satu bulan digabung per jenis. Rincian per anggota ada di menu Neraca Keuangan, tab Riwayat Dana.'],
            'catatan'   => [],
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
    public static function susunShu(array $baris, string $namaPeriode, bool $resmi, ?array $persen = null): array
    {
        $persen ??= Shu::persenSekarang();
        $isi = [];
        foreach ($baris as $i => $b) {
            $isi[] = [$i + 1, $b['nama'], $b['wajib'], $b['jasa'], $b['shr'], $b['shu']];
        }
        $t = Shu::total($baris);

        return [
            'judul'     => 'Laporan SHU ' . $namaPeriode,
            'periode'   => $namaPeriode,
            'peringatan' => $resmi ? [] : ['Ini hitungan sementara karena periode belum ditutup. Angka bisa berubah. Tutup Buku dulu di menu Hitung SHU kalau laporan ini akan dibagikan.'],
            'orientasi' => 'portrait',
            'tabel'     => [[
                'judul'  => '',
                'kolom'  => [['No', 'teks'], ['Nama', 'teks'], ['Simpanan Wajib', 'rp'], ['Jasa Pinjaman', 'rp'], ['SHR', 'rp'], ['SHU Diterima', 'rp']],
                'baris'  => $isi,
                'jumlah' => ['', 'Total', $t['wajib'], $t['jasa'], $t['shr'], $t['shu']],
            ]],
            'catatan'   => [
                'SHU = (Simpanan Wajib x ' . $persen['wajib'] . '%) + (Jasa Pinjaman x ' . $persen['jasa'] . '%) + (SHR x ' . $persen['shr'] . '%), dihitung dari catatan periode ' . $namaPeriode . '.',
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
        $n = Neraca::hitung($bulan, $tahun);

        return self::susunNeraca($n, config('koperasi.jenis_simpanan'), 'Per ' . self::tglTeks(Carbon::parse($n['sampai'])));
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

    // $periodeId kosong = periode yang sedang berjalan (hitungan sementara)
    public static function shu(?int $periodeId = null): array
    {
        $periode = $periodeId ? \App\Models\PeriodeShu::find($periodeId) : null;

        if ($periode && $periode->ditutup()) {
            $baris = ShuTahunan::where('periode_id', $periode->id)->orderBy('nama_anggota')->get()->map(fn ($r) => [
                'nama' => $r->nama_anggota, 'wajib' => (int) $r->total_sim_wajib, 'jasa' => (int) $r->total_jasa_pinjaman,
                'shr' => (int) $r->total_shr, 'shu' => (int) $r->shu_diterima,
            ])->all();

            return self::susunShu($baris, $periode->nama, true,
                ['wajib' => (float) $periode->persen_wajib, 'jasa' => (float) $periode->persen_jasa, 'shr' => (float) $periode->persen_shr]);
        }

        $periode ??= \App\Models\PeriodeShu::berjalan();

        return self::susunShu(Shu::hitungPeriode($periode->mulai, null), $periode->nama, false);
    }
}
