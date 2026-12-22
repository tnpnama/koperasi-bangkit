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

    // Jabatan pengurus. Dipilih saat akun dijadikan Admin (menu Kelola Akun).
    // Urutannya mengikuti daftar 'jabatan' di atas.
    'jabatan_pengurus' => [
        'Pembina',
        'Ketua',
        'Sekretaris',
        'Bendahara 1',
        'Bendahara 2',
        'Badan Pemeriksa',
    ],

    // Jabatan yang hanya boleh dipegang satu Admin aktif pada satu waktu
    'jabatan_tunggal' => ['Ketua', 'Sekretaris', 'Bendahara 1', 'Bendahara 2'],

    // Email wajib untuk semua akun? Selama tahap pengujian dibiarkan false.
    // Kalau sudah dipakai sungguhan, ubah jadi true di sini, atau tulis KOPERASI_EMAIL_WAJIB=true di file .env
    'email_wajib' => env('KOPERASI_EMAIL_WAJIB', false),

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

    // Pembagian SHU (persen). Bisa diubah SuperAdmin di Konfigurasi Sistem.
    'shu' => ['wajib' => 35, 'jasa' => 25, 'shr' => 20],

    'nama_bulan' => [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ],

];