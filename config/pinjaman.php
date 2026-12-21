<?php

return [

    // Jasa pinjaman (% per bulan, dihitung flat dari pokok)
    'jasa_persen' => 1.5,

    'min_nominal'  => 100000,
    'maks_nominal' => 5000000,

    'bulanan' => [
        // Sesuai aturan koperasi: Pinjaman Bulanan selalu dicicil 10 kali
        'tenor' => 10,
    ],

    'sebrakan' => [
        'tenor_maks' => 3,
    ],

    // Modal koperasi di luar simpanan anggota (nanti dipindah ke Konfigurasi Sistem)
    'modal_awal' => 0, 

    'status' => [
        'menunggu_review'      => 'Menunggu Review',
        'antrean'              => 'Antrean',
        'cair'                 => 'Cair',
        'lunas'                => 'Lunas',
        'ditolak'              => 'Ditolak',
        'dibatalkan'           => 'Dibatalkan',
    ],

    // Status yang dianggap "masih berjalan" (menghalangi pengajuan baru jenis yang sama)
    'status_berjalan' => ['menunggu_review', 'antrean', 'cair'],

];