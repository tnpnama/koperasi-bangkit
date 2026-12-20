<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Pengurutan tabel lewat klik judul kolom (?urut=kolom&arah=asc|desc).
 *
 * Pemakaian di controller:
 *
 *   [$urut, $arah] = UrutTabel::terapkan($query, $request, [
 *       'nama' => fn ($q, $arah) => $q->orderByRaw('LOWER(nama_lengkap) ' . $arah),
 *       ...
 *   ], 'nama');
 *
 * Hanya kolom yang didaftarkan yang boleh dipakai, jadi isi alamat dari pengguna tidak pernah masuk ke SQL.
 * Di tampilan, judul kolom dibuat dengan <x-kolom-urut kolom="nama" :urut="$urut" :arah="$arah">Nama</x-kolom-urut>
 */
class UrutTabel
{
    // Hasilnya [kolom yang dipakai, arah]. $arah dipastikan hanya 'asc' atau 'desc'.
    public static function terapkan(Builder $query, Request $request, array $kolom, string $bawaan): array
    {
        $urut = $request->input('urut');
        if (! is_string($urut) || ! isset($kolom[$urut])) {
            $urut = $bawaan;
        }

        $arah = $request->input('arah') === 'desc' ? 'desc' : 'asc';

        $kolom[$urut]($query, $arah);
        $query->orderBy('id'); // pengurut terakhir supaya halaman 1, 2, 3 tidak saling tumpang tindih

        return [$urut, $arah];
    }

    // Nilai kosong (null atau '') selalu diletakkan paling bawah, apa pun arahnya
    public static function kosongDiBawah(Builder $query, string $kolom): void
    {
        $query->orderByRaw("CASE WHEN {$kolom} IS NULL OR {$kolom} = '' THEN 1 ELSE 0 END");
    }

    // Urut berdasarkan angka walau kolomnya berupa teks (NIP, No. HP): yang lebih pendek dihitung lebih kecil
    public static function angkaTeks(Builder $query, string $kolom, string $arah): void
    {
        self::kosongDiBawah($query, $kolom);
        $query->orderByRaw("LENGTH({$kolom}) {$arah}")->orderBy($kolom, $arah);
    }
}
