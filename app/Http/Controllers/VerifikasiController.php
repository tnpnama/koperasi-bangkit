<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Verifikasi;
use Illuminate\Http\Request;

class VerifikasiController extends Controller
{
    // Akun yang sedang menunggu kode (sudah lolos password, belum masuk)
    private function menunggu(Request $request): ?User
    {
        $sesi = $request->session()->get(Verifikasi::SESI);

        if (! is_array($sesi) || ! Verifikasi::sesiMasihBerlaku($sesi['mulai'] ?? null, time())) {
            return null;
        }

        $user = User::find($sesi['user_id'] ?? 0);

        return ($user && $user->status === 'aktif' && filled($user->email)) ? $user : null;
    }

    private function kembaliKeLogin(Request $request, string $pesan)
    {
        $request->session()->forget(Verifikasi::SESI);

        return redirect()->route('login')->withErrors(['username' => $pesan]);
    }

    public function tampil(Request $request)
    {
        $user = $this->menunggu($request);
        if (! $user) {
            return $this->kembaliKeLogin($request, 'Waktu verifikasi habis. Silakan masuk lagi.');
        }

        return view('auth.verifikasi', [
            'emailTersamar' => Verifikasi::samarkan($user->email),
            'tunggu'        => Verifikasi::jedaKirimUlang($user),
        ]);
    }

    public function periksa(Request $request)
    {
        $user = $this->menunggu($request);
        if (! $user) {
            return $this->kembaliKeLogin($request, 'Waktu verifikasi habis. Silakan masuk lagi.');
        }

        $request->validate(['kode' => ['required', 'string', 'max:20']], ['kode.required' => 'Kode wajib diisi.']);

        $hasil = Verifikasi::periksaKode($user, (string) $request->input('kode'));

        if ($hasil['hasil'] === 'habis') {
            return $this->kembaliKeLogin($request, 'Terlalu banyak kode yang salah. Silakan masuk lagi untuk mendapat kode baru.');
        }
        if ($hasil['hasil'] === 'kedaluwarsa') {
            return back()->withErrors(['kode' => 'Kode sudah kedaluwarsa. Tekan "Kirim ulang kode".']);
        }
        if ($hasil['hasil'] === 'salah') {
            return back()->withErrors(['kode' => "Kode salah. Sisa percobaan: {$hasil['sisa']}."]);
        }

        // Kode benar
        $respons = app(AuthController::class)->masuk($request, $user);

        if ($request->boolean('ingat')) {
            $nilai = Verifikasi::ingatPerangkat($user, $request->userAgent());
            $respons->withCookie(cookie(
                Verifikasi::COOKIE, $nilai, Verifikasi::MASA_PERANGKAT_HARI * 24 * 60,
                null, null, $request->isSecure(), true, false, 'lax'
            ));
        }

        return $respons;
    }

    public function kirimUlang(Request $request)
    {
        $user = $this->menunggu($request);
        if (! $user) {
            return $this->kembaliKeLogin($request, 'Waktu verifikasi habis. Silakan masuk lagi.');
        }

        $tunggu = Verifikasi::jedaKirimUlang($user);
        if ($tunggu > 0) {
            return back()->withErrors(['kode' => "Tunggu {$tunggu} detik sebelum meminta kode lagi."]);
        }

        if (! Verifikasi::kirimKode($user)) {
            return back()->withErrors(['kode' => 'Kode gagal dikirim ke email. Coba lagi sebentar.']);
        }

        return back()->with('info', 'Kode baru sudah dikirim. Kode yang lama tidak berlaku lagi.');
    }

    public function batal(Request $request)
    {
        $request->session()->forget(Verifikasi::SESI);

        return redirect()->route('login');
    }
}