<?php

namespace App\Support;

use App\Models\PengajuanData;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aturan pengajuan perubahan data akun.
 *
 * Yang bisa diajukan: nama, NIP, No. HP, email.
 * Yang menyetujui:
 *   - anggota biasa -> Admin atau SuperAdmin
 *   - Admin         -> SuperAdmin
 *   - SuperAdmin    -> SuperAdmin lain (tidak boleh menyetujui pengajuannya sendiri)
 * Pengecekan data unik (NIP, No. HP, email) hanya berlaku di antara akun anggota.
 * Akun SuperAdmin dikecualikan, karena satu orang bisa memegang akun SuperAdmin dan akun anggota.
 */
class PerubahanData
{
    public const LABEL = [
        'nama_lengkap' => 'Nama Lengkap',
        'nip'          => 'NIP',
        'no_hp'        => 'No. HP (WA)',
        'email'        => 'Email',
    ];

    // =====================================================
    //  HITUNGAN MURNI (tidak menyentuh database)
    // =====================================================

    // Merapikan isian: spasi ganda dibuang, No. HP hanya angka, email huruf kecil, NIP dan email kosong menjadi null
    public static function bersihkan(array $masukan): array
    {
        $nip = trim((string) ($masukan['nip'] ?? ''));
        $email = strtolower(trim((string) ($masukan['email'] ?? '')));

        return [
            'nama_lengkap' => trim((string) preg_replace('/\s+/u', ' ', (string) ($masukan['nama_lengkap'] ?? ''))),
            'nip'          => $nip === '' ? null : $nip,
            'no_hp'        => (string) preg_replace('/\D+/', '', (string) ($masukan['no_hp'] ?? '')),
            'email'        => $email === '' ? null : $email,
        ];
    }

    // Kolom yang berbeda dari data akun sekarang: [kolom => ['lama' => ..., 'baru' => ...]]
    public static function selisih(User $user, array $bersih): array
    {
        $hasil = [];

        foreach (array_keys(self::LABEL) as $kolom) {
            $lama = $user->{$kolom} ?? null;
            $baru = $bersih[$kolom] ?? null;

            if ((string) $lama !== (string) $baru) {
                $hasil[$kolom] = ['lama' => $lama, 'baru' => $baru];
            }
        }

        return $hasil;
    }

    // Apakah $pemutus boleh memutuskan pengajuan milik $pengaju?
    public static function boleh(User $pemutus, User $pengaju): bool
    {
        if ((int) $pemutus->id === (int) $pengaju->id) {
            return false;
        }

        if ($pengaju->isSuperadmin() || $pengaju->is_admin) {
            return $pemutus->isSuperadmin();
        }

        return $pemutus->isAdmin();
    }

    // Kalimat singkat: siapa yang menyetujui pengajuan akun ini
    public static function penyetuju(User $pengaju): string
    {
        if ($pengaju->isSuperadmin()) {
            return 'SuperAdmin lain';
        }

        return $pengaju->is_admin ? 'SuperAdmin' : 'pengurus (Admin atau SuperAdmin)';
    }

    // Contoh: Nama Lengkap: "Budi" → "Budi S."; No. HP: "0812" → "0813"
    public static function ringkas(array $lama, array $baru): string
    {
        $bagian = [];

        foreach ($baru as $kolom => $nilaiBaru) {
            $nilaiLama = $lama[$kolom] ?? null;
            $bagian[] = (self::LABEL[$kolom] ?? $kolom)
                . ': "' . (filled($nilaiLama) ? $nilaiLama : '-') . '" → "' . (filled($nilaiBaru) ? $nilaiBaru : '-') . '"';
        }

        return implode('; ', $bagian);
    }

    // =====================================================
    //  DATABASE
    // =====================================================

    // Akun SuperAdmin hanya bisa mengajukan kalau ada SuperAdmin aktif lain yang bisa menyetujui
    public static function adaPasangan(User $pengaju): bool
    {
        return User::where('role', 'superadmin')
            ->where('status', 'aktif')
            ->where('id', '!=', $pengaju->id)
            ->exists();
    }

    // Pesan kalau NIP, No. HP, atau email sudah dipakai anggota lain. null kalau aman.
    public static function bentrok(User $pengaju, array $baru): ?string
    {
        if ($pengaju->isSuperadmin()) {
            return null;
        }

        foreach (['nip', 'no_hp', 'email'] as $kolom) {
            if (! array_key_exists($kolom, $baru) || ! filled($baru[$kolom])) {
                continue;
            }

            $dipakai = User::where('role', 'anggota')
                ->where('id', '!=', $pengaju->id)
                ->where($kolom, $baru[$kolom])
                ->exists();

            if ($dipakai) {
                return self::LABEL[$kolom] . ' "' . $baru[$kolom] . '" sudah dipakai anggota lain.';
            }
        }

        return null;
    }

    // Semua pengajuan yang boleh dilihat dan diputuskan oleh $pemutus (apa pun statusnya)
    public static function lingkup(User $pemutus): Builder
    {
        $query = PengajuanData::query()->where('user_id', '!=', $pemutus->id);

        // Admin hanya mengurus anggota biasa. SuperAdmin mengurus semuanya.
        if (! $pemutus->isSuperadmin()) {
            $query->whereHas('user', fn ($u) => $u->where('role', 'anggota')->where('is_admin', false));
        }

        return $query;
    }

    public static function menungguUntuk(User $pemutus): Builder
    {
        return self::lingkup($pemutus)->where('status', 'menunggu');
    }
}
