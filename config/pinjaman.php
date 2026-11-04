<?php

return [

    // Jasa pinjaman (% per bulan, dihitung flat dari pokok)
    'jasa_persen' => 1.5,

    'min_nominal'  => 100000,
    'maks_nominal' => 5000000,

    'bulanan' => [
        // Aturan: sampai nominal tertentu, lama cicilan maksimal sekian bulan.
        // Angka ini perkiraan sementara, silakan sesuaikan dengan aturan koperasi.
        'tenor_maks' => [
            1000000 => 5,
            2000000 => 8,
            3000000 => 10,
            5000000 => 12,
        ],
    ],

    'sebrakan' => [
        'tenor_maks' => 3,
    ],

    // Modal koperasi di luar simpanan anggota (nanti dipindah ke Konfigurasi Sistem)
    'modal_awal' => 0, 

    'status' => [
        'menunggu_review'      => 'Menunggu Review',
        'disetujui_admin'      => 'Disetujui Admin',
        'antrean'              => 'Antrean',
        'disetujui_superadmin' => 'Disetujui SuperAdmin',
        'cair'                 => 'Cair',
        'lunas'                => 'Lunas',
        'ditolak'              => 'Ditolak',
        'dibatalkan'           => 'Dibatalkan',
    ],

    // Status yang dianggap "masih berjalan" (menghalangi pengajuan baru jenis yang sama)
    'status_berjalan' => ['menunggu_review', 'disetujui_admin', 'antrean', 'disetujui_superadmin', 'cair'],

];