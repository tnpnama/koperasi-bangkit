<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pengaturan sistem yang bisa diubah SuperAdmin lewat menu Konfigurasi Sistem.
 *
 * Angka bawaan tetap ada di folder config. Tabel `konfigurasi` hanya berisi
 * pengaturan yang pernah diubah, dan nilainya menimpa config setiap halaman dibuka
 * (lihat App\Http\Middleware\MuatKonfigurasi). Karena itu kode lain
 * tidak perlu diubah: mereka tetap memanggil config('...') seperti biasa.
 *
 * Mau menambah pengaturan baru? Cukup tambah satu blok di DAFTAR.
 */
class Konfigurasi
{
    // tipe: teks | rupiah | persen | bulan
    // config: alamat nilai itu di folder config
    // bawaan / bawaan_dari: dipakai kalau di config belum ada nilainya
    public const DAFTAR = [
        'nama_koperasi' => [
            'grup' => 'Identitas', 'label' => 'Nama lengkap koperasi',
            'config' => 'koperasi.nama', 'tipe' => 'teks', 'bawaan' => 'Koperasi Bangkit SMKN 1 Rajadesa',
            'bantuan' => 'Nama resmi. Tampil di judul tab browser, dan nanti di laporan serta surat.',
        ],
        'nama_singkat' => [
            'grup' => 'Identitas', 'label' => 'Nama singkat koperasi',
            'config' => 'koperasi.nama_singkat', 'tipe' => 'teks', 'bawaan' => 'Koperasi Bangkit',
            'bantuan' => 'Tampil besar di menu samping dan halaman masuk.',
        ],
        'nama_sekolah' => [
            'grup' => 'Identitas', 'label' => 'Nama sekolah',
            'config' => 'koperasi.sekolah', 'tipe' => 'teks', 'bawaan' => 'SMKN 1 Rajadesa',
            'bantuan' => 'Tampil di bawah nama singkat, di menu samping dan halaman masuk.',
        ],

        'nama_ketua' => [
            'grup' => 'Pengurus', 'label' => 'Nama Ketua koperasi',
            'config' => 'koperasi.ketua', 'tipe' => 'teks', 'bawaan' => '', 'opsional' => true,
            'bantuan' => 'Dicetak di kolom tanda tangan laporan dan surat. Boleh dikosongkan.',
        ],
        'nama_bendahara' => [
            'grup' => 'Pengurus', 'label' => 'Nama Bendahara koperasi',
            'config' => 'koperasi.bendahara', 'tipe' => 'teks', 'bawaan' => '', 'opsional' => true,
            'bantuan' => 'Dicetak di kolom tanda tangan laporan dan surat. Boleh dikosongkan.',
        ],

        'simpanan_pokok' => [
            'grup' => 'Simpanan', 'label' => 'Simpanan Pokok (dibayar sekali)',
            'config' => 'koperasi.nominal.pokok', 'tipe' => 'rupiah', 'min' => 1, 'max' => 1000000000,
        ],
        'simpanan_wajib' => [
            'grup' => 'Simpanan', 'label' => 'Simpanan Wajib (per bulan)',
            'config' => 'koperasi.nominal.wajib', 'tipe' => 'rupiah', 'min' => 1, 'max' => 1000000000,
            'bantuan' => 'Bulan yang sudah tersimpan di Input Simpanan Bulanan tidak ikut berubah.',
        ],
        'shr_bawaan' => [
            'grup' => 'Simpanan', 'label' => 'SHR bawaan (per bulan)',
            'config' => 'koperasi.nominal.shr', 'tipe' => 'rupiah', 'min' => 0, 'max' => 1000000000,
            'bantuan' => 'Angka awal di Input Simpanan Bulanan. Bulan yang sudah tersimpan tidak ikut berubah.',
        ],

        'jasa_persen' => [
            'grup' => 'Pinjaman', 'label' => 'Jasa pinjaman (% per bulan)',
            'config' => 'pinjaman.jasa_persen', 'tipe' => 'persen', 'min' => 0, 'max' => 100,
            'bantuan' => 'Hanya berlaku untuk pengajuan baru. Pengajuan dan pinjaman yang sudah ada tidak berubah.',
        ],
        'denda_persen' => [
            'grup' => 'Pinjaman', 'label' => 'Denda keterlambatan (% per bulan)',
            'config' => 'pinjaman.denda_persen', 'bawaan_dari' => 'pinjaman.jasa_persen',
            'tipe' => 'persen', 'min' => 0, 'max' => 100,
            'bantuan' => 'Denda yang sudah tercatat di cicilan tidak berubah. Denda baru memakai angka ini.',
        ],
        'pinjaman_min' => [
            'grup' => 'Pinjaman', 'label' => 'Nominal pinjaman minimal',
            'config' => 'pinjaman.min_nominal', 'tipe' => 'rupiah', 'min' => 1, 'max' => 1000000000,
        ],
        'pinjaman_maks' => [
            'grup' => 'Pinjaman', 'label' => 'Nominal pinjaman maksimal',
            'config' => 'pinjaman.maks_nominal', 'tipe' => 'rupiah', 'min' => 1, 'max' => 1000000000,
        ],
        'sebrakan_tenor' => [
            'grup' => 'Pinjaman', 'label' => 'Lama maksimal Pinjaman Sebrakan (bulan)',
            'config' => 'pinjaman.sebrakan.tenor_maks', 'tipe' => 'bulan', 'min' => 1, 'max' => 12,
        ],

        'shu_wajib' => [
            'grup' => 'SHU', 'label' => 'SHU dari Simpanan Wajib (%)',
            'config' => 'koperasi.shu.wajib', 'tipe' => 'persen', 'min' => 0, 'max' => 100,
            'bantuan' => 'Berlaku untuk periode SHU yang belum ditutup. Periode yang sudah ditutup memakai persentase saat ditutup.',
        ],
        'shu_jasa' => [
            'grup' => 'SHU', 'label' => 'SHU dari Jasa Pinjaman (%)',
            'config' => 'koperasi.shu.jasa', 'tipe' => 'persen', 'min' => 0, 'max' => 100,
        ],
        'shu_shr' => [
            'grup' => 'SHU', 'label' => 'SHU dari SHR (%)',
            'config' => 'koperasi.shu.shr', 'tipe' => 'persen', 'min' => 0, 'max' => 100,
        ],

        'modal_awal' => [
            'grup' => 'Modal Koperasi', 'label' => 'Modal awal di luar simpanan anggota',
            'config' => 'pinjaman.modal_awal', 'tipe' => 'rupiah', 'min' => 0, 'max' => 100000000000,
            'bantuan' => 'Dipakai untuk menghitung dana yang bisa dipinjamkan dan Neraca. Mengubahnya ikut mengubah angka Neraca bulan-bulan sebelumnya, jadi sebaiknya diisi sekali saja di awal.',
        ],
    ];

    // ===== Membaca =====

    // Nilai yang berlaku sekarang (sudah termasuk yang tersimpan di database)
    public static function nilai(string $kunci): mixed
    {
        $d = self::DAFTAR[$kunci];
        $bawaan = isset($d['bawaan_dari']) ? config($d['bawaan_dari']) : ($d['bawaan'] ?? null);

        return config($d['config'], $bawaan);
    }

    // Menimpa config dengan nilai dari database. Dipanggil middleware di setiap halaman.
    public static function muat(): void
    {
        try {
            $baris = DB::table('konfigurasi')->pluck('nilai', 'kunci');
        } catch (\Throwable $e) {
            return; // tabel belum dibuat (migrate belum dijalankan), pakai angka bawaan
        }

        foreach ($baris as $kunci => $nilai) {
            $d = self::DAFTAR[$kunci] ?? null;
            if ($d) {
                config([$d['config'] => self::ubahTipe($d['tipe'], (string) $nilai)]);
            }
        }
    }

    // ===== Format =====

    public static function ubahTipe(string $tipe, string $nilai): mixed
    {
        return match ($tipe) {
            'teks'   => $nilai,
            'persen' => (float) $nilai,
            default  => (int) $nilai,
        };
    }

    // Tampilan di kotak isian: 5000000 -> "5.000.000", 1.5 -> "1,5"
    public static function tampil(string $tipe, mixed $nilai): string
    {
        return match ($tipe) {
            'rupiah' => number_format((int) $nilai, 0, ',', '.'),
            'persen' => str_replace('.', ',', (string) $nilai),
            default  => (string) $nilai,
        };
    }

    // ===== Memeriksa isian =====

    // Membersihkan isian: titik/spasi pada rupiah dibuang, "1,5%" menjadi "1.5"
    public static function bersihkan(string $tipe, mixed $mentah): mixed
    {
        $teks = trim((string) $mentah);

        if ($teks === '' || $tipe === 'teks') {
            return $teks;
        }

        if ($tipe === 'persen') {
            return str_replace([',', '%', ' '], ['.', '', ''], $teks);
        }

        // rupiah dan bulan: kalau tidak ada angka sama sekali, biarkan supaya ditolak pemeriksaan
        return preg_match('/\d/', $teks) ? Pinjaman::angka($teks) : $teks;
    }

    public static function bersihkanSemua(Request $request): array
    {
        $hasil = [];
        foreach (self::DAFTAR as $kunci => $d) {
            $hasil[$kunci] = self::bersihkan($d['tipe'], $request->input($kunci));
        }

        return $hasil;
    }

    public static function aturan(): array
    {
        $aturan = [];
        foreach (self::DAFTAR as $kunci => $d) {
            $aturan[$kunci] = match ($d['tipe']) {
                'teks'   => ! empty($d['opsional'])
                    ? ['nullable', 'string', 'max:100']
                    : ['required', 'string', 'max:100'],
                'persen' => ['required', 'numeric', 'min:' . $d['min'], 'max:' . $d['max']],
                default  => ['required', 'integer', 'min:' . $d['min'], 'max:' . $d['max']],
            };
        }

        return $aturan;
    }

    public static function pesan(): array
    {
        $pesan = [];
        foreach (self::DAFTAR as $kunci => $d) {
            $l = $d['label'];

            $pesan["$kunci.required"] = "$l wajib diisi.";
            $pesan["$kunci.integer"]  = "$l harus berupa angka bulat.";
            $pesan["$kunci.numeric"]  = "$l harus berupa angka.";
            $pesan["$kunci.string"]   = "$l harus berupa tulisan.";

            if ($d['tipe'] === 'teks') {
                $pesan["$kunci.max"] = "$l maksimal 100 huruf.";
            } else {
                $pesan["$kunci.min"] = "$l tidak boleh kurang dari " . self::tampil($d['tipe'], $d['min']) . '.';
                $pesan["$kunci.max"] = "$l tidak boleh lebih dari " . self::tampil($d['tipe'], $d['max']) . '.';
            }
        }

        return $pesan;
    }
}