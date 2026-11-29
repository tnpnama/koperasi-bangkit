<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Verifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = User::where('username', $data['username'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return back()
                ->withErrors(['username' => 'Username atau password salah.'])
                ->onlyInput('username');
        }

        // Akun nonaktif tidak boleh masuk
        if ($user->status !== 'aktif') {
            return back()
                ->withErrors(['username' => 'Akun ini sudah dinonaktifkan. Hubungi pengurus koperasi.'])
                ->onlyInput('username');
        }

        // Akun tanpa email, atau di perangkat yang sudah dipercaya: langsung masuk
        if (! Verifikasi::perluKode($user, $request)) {
            return $this->masuk($request, $user);
        }

        // Selain itu: kirim kode ke email, lalu tunggu kodenya dimasukkan
        if (! Verifikasi::kirimKode($user)) {
            return back()
                ->withErrors(['username' => 'Kode verifikasi gagal dikirim ke email. Coba lagi sebentar, atau hubungi pengurus koperasi.'])
                ->onlyInput('username');
        }

        $request->session()->put(Verifikasi::SESI, ['user_id' => $user->id, 'mulai' => time()]);

        return redirect()->route('verifikasi.tampil');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // Menyelesaikan login (dipakai juga oleh VerifikasiController)
    public function masuk(Request $request, User $user)
    {
        Auth::login($user);
        $request->session()->forget(Verifikasi::SESI);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}