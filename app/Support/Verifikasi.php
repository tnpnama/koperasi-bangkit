<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Verifikasi login 2 langkah lewat email.
 *
 * Alurnya: username dan password benar -> kode 6 angka dikirim ke email akun -> kode dimasukkan -> masuk.
 * Akun yang belum punya email login seperti biasa (tanpa kode). Perangkat yang dipilih
 * "ingat perangkat ini" tidak diminta kode selama 30 hari.
 *
 * Kode dan token perangkat tidak disimpan apa adanya, hanya sidik jarinya (HMAC dengan APP_KEY).
 */
class Verifikasi
{
    public const PANJANG_KODE = 6;
    public const MASA_KODE_MENIT = 10;
    public const MAKS_PERCOBAAN = 5;
    public const JEDA_KIRIM_ULANG = 60;     // detik
    public const MASA_SESI_MENIT = 15;      // batas waktu dari login sampai kode dimasukkan
    public const MASA_PERANGKAT_HARI = 30;
    public const MAKS_PERANGKAT = 10;       // per akun
    public const COOKIE = 'perangkat_tepercaya';
    public const SESI = 'verifikasi';

    // =====================================================
    //  HITUNGAN MURNI (tidak menyentuh database)
    // =====================================================

    public static function buatKode(): string
    {
        return str_pad((string) random_int(0, 10 ** self::PANJANG_KODE - 1), self::PANJANG_KODE, '0', STR_PAD_LEFT);
    }

    public static function tokenBaru(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function sidikJari(string $nilai, string $kunci): string
    {
        return hash_hmac('sha256', $nilai, $kunci);
    }

    // Isian kode: spasi atau tanda baca yang terketik ikut dibuang
    public static function bersihkanKode(string $isian): string
    {
        return (string) preg_replace('/\D+/', '', $isian);
    }

    // Contoh: budi.santoso@example.com menjadi bu***@example.com
    public static function samarkan(string $email): string
    {
        $pos = strrpos($email, '@');
        if ($pos === false || $pos === 0) {
            return '***';
        }

        $depan = substr($email, 0, $pos);

        return substr($depan, 0, min(2, max(strlen($depan) - 1, 1))) . '***' . substr($email, $pos);
    }

    // Sisa detik sebelum kode boleh dikirim ulang
    public static function sisaJeda(?int $terakhirKirim, int $sekarang): int
    {
        if ($terakhirKirim === null) {
            return 0;
        }

        return max(self::JEDA_KIRIM_ULANG - ($sekarang - $terakhirKirim), 0);
    }

    public static function sesiMasihBerlaku(?int $mulai, int $sekarang): bool
    {
        return $mulai !== null && $sekarang - $mulai <= self::MASA_SESI_MENIT * 60;
    }

    // Nama perangkat yang mudah dibaca dari user agent, contoh: "Chrome di Android"
    public static function namaPerangkat(?string $userAgent): string
    {
        $ua = (string) $userAgent;
        if ($ua === '') {
            return 'Perangkat tidak dikenal';
        }

        $peramban = match (true) {
            str_contains($ua, 'Edg')                                 => 'Edge',
            str_contains($ua, 'OPR') || str_contains($ua, 'Opera')   => 'Opera',
            str_contains($ua, 'Firefox')                             => 'Firefox',
            str_contains($ua, 'Chrome') || str_contains($ua, 'CriOS') => 'Chrome',
            str_contains($ua, 'Safari')                              => 'Safari',
            default                                                  => null,
        };

        $sistem = match (true) {
            str_contains($ua, 'Android')                                                  => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') || str_contains($ua, 'iPod') => 'iOS',
            str_contains($ua, 'Windows')                                                  => 'Windows',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh')               => 'macOS',
            str_contains($ua, 'CrOS')                                                     => 'ChromeOS',
            str_contains($ua, 'Linux')                                                    => 'Linux',
            default                                                                       => null,
        };

        if ($peramban && $sistem) {
            return "{$peramban} di {$sistem}";
        }

        return $peramban ?? $sistem ?? 'Perangkat tidak dikenal';
    }

    // Isi cookie "id|token" menjadi [id, token], atau null kalau bentuknya salah
    public static function bacaCookie(?string $nilai): ?array
    {
        if (! is_string($nilai) || ! preg_match('/^(\d+)\|([a-f0-9]{64})$/', $nilai, $m)) {
            return null;
        }

        return [(int) $m[1], $m[2]];
    }

    // Menentukan hasil pemeriksaan kode.
    //   $baris : ['kode_hash', 'kedaluwarsa' (detik unix), 'percobaan' (sebelum percobaan ini)] atau null
    // Hasil: ['hasil' => ok | salah | kedaluwarsa | habis, 'sisa' => sisa percobaan]
    public static function putuskan(?array $baris, string $kode, string $kunci, int $sekarang): array
    {
        if (! $baris || $sekarang > $baris['kedaluwarsa']) {
            return ['hasil' => 'kedaluwarsa', 'sisa' => 0];
        }
        if ($baris['percobaan'] >= self::MAKS_PERCOBAAN) {
            return ['hasil' => 'habis', 'sisa' => 0];
        }
        if (hash_equals($baris['kode_hash'], self::sidikJari($kode, $kunci))) {
            return ['hasil' => 'ok', 'sisa' => self::MAKS_PERCOBAAN - $baris['percobaan'] - 1];
        }

        $sisa = self::MAKS_PERCOBAAN - ($baris['percobaan'] + 1);

        return ['hasil' => $sisa <= 0 ? 'habis' : 'salah', 'sisa' => max($sisa, 0)];
    }

    // =====================================================
    //  DATABASE DAN EMAIL
    // =====================================================

    private static function kunci(): string
    {
        return (string) config('app.key');
    }

    // Apakah login ini perlu kode? Tidak perlu kalau akun belum punya email, atau perangkatnya sudah dipercaya.
    public static function perluKode(User $user, Request $request): bool
    {
        if (! filled($user->email)) {
            return false;
        }

        $cookie = self::bacaCookie($request->cookie(self::COOKIE));
        if ($cookie && $cookie[0] === (int) $user->id) {
            $ada = DB::table('perangkat_tepercaya')
                ->where('user_id', $user->id)
                ->where('token_hash', self::sidikJari($cookie[1], self::kunci()))
                ->where('kedaluwarsa_pada', '>', now())
                ->exists();

            if ($ada) {
                return false;
            }
        }

        return true;
    }

    // Detik sampai kode boleh dikirim ulang
    public static function jedaKirimUlang(User $user): int
    {
        $terakhir = DB::table('kode_login')->where('user_id', $user->id)->max('created_at');

        return self::sisaJeda($terakhir ? strtotime((string) $terakhir) : null, time());
    }

    // Membuat kode baru dan mengirimnya ke email akun. false kalau email gagal terkirim.
    public static function kirimKode(User $user): bool
    {
        $kode = self::buatKode();

        // Kode lama tidak berlaku lagi
        DB::table('kode_login')->where('user_id', $user->id)->delete();
        DB::table('kode_login')->insert([
            'user_id'          => $user->id,
            'kode_hash'        => self::sidikJari($kode, self::kunci()),
            'kedaluwarsa_pada' => now()->addMinutes(self::MASA_KODE_MENIT),
            'percobaan'        => 0,
            'created_at'       => now(),
        ]);

        $koperasi = config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa');
        $singkat = config('koperasi.nama_singkat', 'Koperasi Bangkit');
        $isi = "Halo {$user->nama_lengkap},\n\n"
            . "Kode verifikasi login Anda di {$koperasi}:\n\n"
            . "    {$kode}\n\n"
            . 'Kode berlaku ' . self::MASA_KODE_MENIT . " menit. Jangan berikan kode ini kepada siapa pun, termasuk pengurus koperasi.\n\n"
            . "Jika Anda tidak sedang mencoba masuk, abaikan email ini dan beri tahu pengurus bahwa password Anda mungkin diketahui orang lain.\n";

        try {
            Mail::raw($isi, function ($pesan) use ($user, $kode, $singkat) {
                $pesan->to($user->email)->subject("Kode login {$kode} - {$singkat}");
            });
        } catch (\Throwable $e) {
            report($e);
            DB::table('kode_login')->where('user_id', $user->id)->delete();

            return false;
        }

        return true;
    }

    // Memeriksa kode yang dimasukkan. Hasil: lihat putuskan(). Kode yang benar langsung dihapus (sekali pakai).
    public static function periksaKode(User $user, string $isian): array
    {
        $kode = self::bersihkanKode($isian);
        $baris = DB::table('kode_login')->where('user_id', $user->id)->orderByDesc('id')->first();

        $data = $baris ? [
            'kode_hash'   => $baris->kode_hash,
            'kedaluwarsa' => strtotime((string) $baris->kedaluwarsa_pada),
            'percobaan'   => (int) $baris->percobaan,
        ] : null;

        // Hitung percobaan dulu, baru dibandingkan, supaya tebakan beruntun tetap dibatasi
        if ($baris) {
            DB::table('kode_login')->where('id', $baris->id)->increment('percobaan');
        }

        $hasil = self::putuskan($data, $kode, self::kunci(), time());

        if ($hasil['hasil'] === 'ok' || $hasil['hasil'] === 'habis') {
            DB::table('kode_login')->where('user_id', $user->id)->delete();
        }

        return $hasil;
    }

    // Mencatat perangkat ini sebagai tepercaya. Hasilnya isi cookie.
    public static function ingatPerangkat(User $user, ?string $userAgent): string
    {
        $token = self::tokenBaru();

        DB::table('perangkat_tepercaya')->where('kedaluwarsa_pada', '<', now())->delete();
        DB::table('perangkat_tepercaya')->insert([
            'user_id'          => $user->id,
            'token_hash'       => self::sidikJari($token, self::kunci()),
            'kedaluwarsa_pada' => now()->addDays(self::MASA_PERANGKAT_HARI),
            'user_agent'       => $userAgent ? mb_substr($userAgent, 0, 255) : null,
            'created_at'       => now(),
        ]);

        // Simpan paling banyak MAKS_PERANGKAT perangkat terbaru per akun
        $simpan = DB::table('perangkat_tepercaya')->where('user_id', $user->id)
            ->orderByDesc('id')->limit(self::MAKS_PERANGKAT)->pluck('id');
        DB::table('perangkat_tepercaya')->where('user_id', $user->id)->whereNotIn('id', $simpan)->delete();

        return $user->id . '|' . $token;
    }

    // Dipakai saat email akun diganti: semua perangkat tepercaya dan kode lama tidak berlaku lagi
    public static function cabutSemua(User $user): void
    {
        DB::table('perangkat_tepercaya')->where('user_id', $user->id)->delete();
        DB::table('kode_login')->where('user_id', $user->id)->delete();
    }

    // Daftar perangkat tepercaya milik akun yang masih berlaku. Perangkat yang sedang dipakai ditandai ($p->ini).
    public static function daftarPerangkat(User $user, Request $request): \Illuminate\Support\Collection
    {
        $cookie = self::bacaCookie($request->cookie(self::COOKIE));
        $sidikIni = ($cookie && $cookie[0] === (int) $user->id)
            ? self::sidikJari($cookie[1], self::kunci())
            : null;

        return DB::table('perangkat_tepercaya')
            ->where('user_id', $user->id)
            ->where('kedaluwarsa_pada', '>', now())
            ->orderByDesc('id')
            ->get()
            ->map(function ($p) use ($sidikIni) {
                $p->ini = $sidikIni !== null && hash_equals((string) $p->token_hash, $sidikIni);
                $p->nama = self::namaPerangkat($p->user_agent);

                return $p;
            });
    }

    // Mencabut satu perangkat milik akun ini. false kalau perangkatnya tidak ditemukan.
    public static function cabutPerangkat(User $user, int $id): bool
    {
        return DB::table('perangkat_tepercaya')->where('user_id', $user->id)->where('id', $id)->delete() > 0;
    }

    // Mencabut semua perangkat tepercaya akun ini. Hasilnya jumlah yang dicabut.
    public static function cabutSemuaPerangkat(User $user): int
    {
        return DB::table('perangkat_tepercaya')->where('user_id', $user->id)->delete();
    }
}
