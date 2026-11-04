<?php

return [

    // Daftar jabatan (untuk pilihan di form dan filter).
    // Mau menambah jabatan baru? Cukup tambah satu baris di sini.
    'jabatan' => [
        'Pembina',
        'Ketua',
        'Sekretaris',
        'Bendahara 1',
        'Bendahara 2',
        'Badan Pemeriksa',
        'Anggota',
    ],

    // Alasan saat menonaktifkan akun
    'alasan_nonaktif' => [
        'Pindah sekolah',
        'Pensiun',
        'Mengundurkan diri',
        'Meninggal dunia',
        'Lainnya',
    ],

    // Jenis simpanan
    'jenis_simpanan' => [
        'pokok'    => 'Simpanan Pokok',
        'wajib'    => 'Simpanan Wajib',
        'shr'      => 'SHR',
        'sukarela' => 'Simpanan Lainnya',
    ],
    'jenis_singkat' => [
        'pokok'    => 'Pokok',
        'wajib'    => 'Wajib',
        'shr'      => 'SHR',
        'sukarela' => 'Lainnya',
    ],

    // Nominal bawaan (nanti dipindah ke menu Konfigurasi Sistem)
    'nominal' => [
        'pokok' => 50000,
        'wajib' => 25000,
        'shr'   => 10000,
    ],

    'nama_bulan' => [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ],

];