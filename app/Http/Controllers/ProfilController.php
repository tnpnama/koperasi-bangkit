<?php

namespace App\Http\Controllers;

use App\Models\UserLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfilController extends Controller
{
    // ===== Halaman profil: data pribadi (hanya dilihat) dan ganti password =====
    public function index()
    {
        return view('profil.index', ['u' => auth()->user()]);
    }

    // ===== Ganti password sendiri =====
    public function ubahPassword(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:6', 'max:50', 'confirmed'],
        ], [
            'password_lama.required'     => 'Password lama wajib diisi.',
            'password_baru.required'     => 'Password baru wajib diisi.',
            'password_baru.min'          => 'Password baru minimal 6 karakter.',
            'password_baru.max'          => 'Password baru maksimal 50 karakter.',
            'password_baru.confirmed'    => 'Ulangi password baru belum sama dengan password baru.',
        ]);

        if (! Hash::check($request->input('password_lama'), $user->password)) {
            return back()->withErrors(['password_lama' => 'Password lama salah.']);
        }

        if ($request->input('password_baru') === $request->input('password_lama')) {
            return back()->withErrors(['password_baru' => 'Password baru harus berbeda dari password lama.']);
        }

        // setPasswordBaru juga memperbarui salinan password yang bisa dilihat Admin
        $user->setPasswordBaru($request->input('password_baru'));
        $user->save();

        // Catatan riwayat akun (isi password tidak dicatat)
        UserLog::create([
            'user_id'             => $user->id,
            'nama_saat_itu'       => $user->nama_lengkap,
            'aksi'                => 'Ganti password sendiri',
            'keterangan'          => null,
            'dilakukan_oleh_id'   => $user->id,
            'dilakukan_oleh_nama' => $user->nama_lengkap,
        ]);

        return redirect()->route('anggota.profil.index')
            ->with('sukses', 'Password berhasil diganti. Pakai password baru saat masuk berikutnya.');
    }
}