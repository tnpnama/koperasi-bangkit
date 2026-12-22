<?php

namespace App\Support;

use ZipArchive;

/**
 * Pembuat berkas .xlsx sederhana (tanpa paket tambahan, memakai ZipArchive bawaan PHP).
 * Satu lembar, baris judul tebal, angka disimpan sebagai angka supaya bisa dijumlah di Excel.
 */
class Xlsx
{
    /**
     * @param array $baris  Daftar baris. Tiap sel: nilai biasa, atau ['v' => nilai, 'tebal' => bool, 'angka' => bool, 'rp' => bool]
     * @param array $lebar  Lebar tiap kolom (opsional)
     */
    public static function buat(string $namaLembar, array $baris, array $lebar = []): string
    {
        $berkas = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        $zip->open($berkas, ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::esc(self::namaLembar($namaLembar)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        // Gaya: 0 biasa, 1 tebal, 2 rupiah, 3 rupiah tebal
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="164" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
            . '</cellXfs></styleSheet>');

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        if ($lebar) {
            $xml .= '<cols>';
            foreach (array_values($lebar) as $i => $w) {
                $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }
        $xml .= '<sheetData>';
        foreach (array_values($baris) as $r => $sel) {
            $xml .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($sel) as $c => $s) {
                if (! is_array($s)) {
                    $s = ['v' => $s];
                }
                $v = $s['v'] ?? '';
                if ($v === '' || $v === null) {
                    continue;
                }
                $ref = self::kolom($c) . ($r + 1);
                $tebal = ! empty($s['tebal']);
                if (! empty($s['rp'])) {
                    $xml .= '<c r="' . $ref . '" s="' . ($tebal ? 3 : 2) . '"><v>' . (0 + $v) . '</v></c>';
                } else {
                    $xml .= '<c r="' . $ref . '" s="' . ($tebal ? 1 : 0) . '" t="inlineStr"><is><t xml:space="preserve">' . self::esc((string) $v) . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);

        $zip->close();
        $isi = file_get_contents($berkas);
        @unlink($berkas);

        return $isi;
    }

    // Dari struktur laporan (lihat Laporan.php) menjadi satu lembar
    public static function dariLaporan(array $lap, string $koperasi): string
    {
        $baris = [
            [['v' => $koperasi, 'tebal' => true]],
            [['v' => $lap['judul'], 'tebal' => true]],
            [$lap['periode']],
        ];

        foreach ($lap['tabel'] as $t) {
            $baris[] = [];
            if (! empty($t['judul'])) {
                $baris[] = [['v' => $t['judul'], 'tebal' => true]];
            }
            $baris[] = array_map(fn ($k) => ['v' => $k[0], 'tebal' => true], $t['kolom']);

            $semua = $t['baris'];
            $jumlahIdx = null;
            if (! empty($t['jumlah'])) {
                $semua[] = $t['jumlah'];
                $jumlahIdx = count($semua) - 1;
            }
            foreach ($semua as $n => $b) {
                $sel = [];
                foreach ($t['kolom'] as $i => [$nama, $tipe]) {
                    $nilai = $b[$i] ?? null;
                    $tebal = $n === $jumlahIdx;
                    if ($tipe === 'rp' && $nilai !== null && $nilai !== '') {
                        $sel[] = ['v' => (int) $nilai, 'rp' => true, 'tebal' => $tebal];
                    } else {
                        $sel[] = ['v' => Laporan::tampil($nilai, $tipe), 'tebal' => $tebal];
                    }
                }
                $baris[] = $sel;
            }
        }

        foreach ($lap['catatan'] ?? [] as $c) {
            $baris[] = [];
            $baris[] = [$c];
        }

        $jumlahKolom = max(array_map(fn ($t) => count($t['kolom']), $lap['tabel']) ?: [1]);
        $lebar = [];
        for ($i = 0; $i < $jumlahKolom; $i++) {
            $lebar[] = $i === 0 || $i === 1 ? 28 : 18;
        }

        return self::buat($lap['judul'], $baris, $lebar);
    }

    private static function kolom(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }

        return $s;
    }

    private static function namaLembar(string $n): string
    {
        $n = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $n);

        return mb_substr(trim($n) ?: 'Laporan', 0, 31);
    }

    private static function esc(string $s): string
    {
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $s);

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
