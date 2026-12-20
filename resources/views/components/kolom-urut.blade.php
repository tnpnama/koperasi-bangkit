{{--
    Judul kolom tabel yang bisa diklik untuk mengurutkan.
    Pemakaian: <x-kolom-urut kolom="nama" :urut="$urut" :arah="$arah">Nama</x-kolom-urut>
      kolom = nama kunci kolom (sesuai daftar di controller)
      urut  = kolom yang sedang dipakai mengurutkan
      arah  = 'asc' atau 'desc'
    Klik pertama: urut naik (A-Z, kecil ke besar). Klik lagi: urut turun.
--}}
@props(['kolom', 'urut', 'arah' => 'asc'])
@php
    $aktif = $urut === $kolom;
    $arahBerikut = $aktif && $arah === 'asc' ? 'desc' : 'asc';
    // Filter dan pencarian tetap dibawa, halaman kembali ke 1
    $tautan = request()->fullUrlWithQuery(['urut' => $kolom, 'arah' => $arahBerikut, 'page' => null]);
    $ikon = $aktif ? ($arah === 'asc' ? 'bi-caret-up-fill' : 'bi-caret-down-fill') : 'bi-arrow-down-up';
@endphp
@once
    <style>
        .urut-th { color: inherit; text-decoration: none; white-space: nowrap; }
        .urut-th i { font-size: 11px; margin-left: 4px; opacity: .35; }
        .urut-th:hover i { opacity: .8; }
        .urut-th.aktif i { opacity: 1; color: var(--ungu); }
        .urut-th:focus-visible { outline: 2px solid var(--ungu); outline-offset: 2px; border-radius: 3px; }
    </style>
@endonce
<th {{ $attributes }} aria-sort="{{ $aktif ? ($arah === 'asc' ? 'ascending' : 'descending') : 'none' }}">
    <a href="{{ $tautan }}" class="urut-th {{ $aktif ? 'aktif' : '' }}" title="Urutkan menurut kolom ini">{{ $slot }}<i class="bi {{ $ikon }}"></i></a>
</th>
