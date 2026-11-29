<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserLog;
use App\Support\Verifikasi;
use Illuminate\Http\Request;

class AkunController extends Controller
{
    // ===== Daftar semua akun =====
    public function index(Request $request)
    {
        $query = User::query();

        if ($cari = $request->input('cari')) {
            $query->where(function ($q) use ($cari) {
                $q->where('nama_lengkap', 'like', "%{$cari}%")
                  ->orWhere('username', 'like', "%{$cari}%");
            });
        }

        switch ($request->input('role')) {
            case 'superadmin':
                $query->where('role', 'superadmin');
                break;
            case 'admin':
                $query->where('role', 'anggota')->where('is_admin', true);
                break;
            case 'anggota':
                $query->where('role', 'anggota')->where('is_admin', false);
                break;
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Akun yang belum punya email (login tanpa kode)
        $kosongEmail = fn ($q) => $q->whereNull('email')->orWhere('email', '');
        if ($request->input('email') === 'kosong') {
            $query->where($kosongEmail);
        }

        // Urutan: SuperAdmin, lalu Admin, lalu anggota biasa (A-Z)
        $akun = $query
            ->orderByRaw("role = 'superadmin' desc")
            ->orderByDesc('is_admin')
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        $jumlah = [
            'superadmin' => User::where('role', 'superadmin')->count(),
            'admin'      => User::where('role', 'anggota')->where('is_admin', true)->count(),
            'anggota'    => User::where('role', 'anggota')->count(),
        ];

        $tanpaEmail = User::where('status', 'aktif')->where($kosongEmail)->count();

        return view('akun.index', compact('akun', 'jumlah', 'tanpaEmail'));
    }

    // ===== Jadikan Admin =====
    public function jadikanAdmin(Request $request, User $akun)
    {
        abort_if($akun->role !== 'anggota', 404);

        if ($akun->status !== 'aktif') {
            return back()->with('error', 'Akun nonaktif tidak bisa dijadikan Admin. Aktifkan dulu akunnya.');
        }
        if ($akun->is_admin) {
            return back()->with('error', 'Akun ini sudah berstatus Admin.');
        }

        $akun->is_admin = true;
        $akun->save();

        $catatan = mb_substr(trim((string) $request->input('catatan')), 0, 255);
        $keterangan = "Jabatan saat itu: {$akun->jabatan}" . ($catatan !== '' ? ". Catatan: {$catatan}" : '');
        $this->catat($akun, 'Dijadikan Admin', $keterangan);

        return back()->with('sukses', "{$akun->nama_lengkap} sekarang berstatus Admin.");
    }

    // ===== Copot Admin =====
    public function copotAdmin(Request $request, User $akun)
    {
        abort_if($akun->role !== 'anggota', 404);

        if (! $akun->is_admin) {
            return back()->with('error', 'Akun ini bukan Admin.');
        }

        $akun->is_admin = false;
        $akun->save();

        $catatan = mb_substr(trim((string) $request->input('catatan')), 0, 255);
        $keterangan = "Jabatan saat itu: {$akun->jabatan}" . ($catatan !== '' ? ". Catatan: {$catatan}" : '');
        $this->catat($akun, 'Status Admin dicopot', $keterangan);

        return back()->with('sukses', "Status Admin {$akun->nama_lengkap} sudah dicopot.");
    }

    // ===== Email akun SuperAdmin (akun SuperAdmin tidak punya halaman edit lain) =====
    public function ubahEmail(Request $request, User $akun)
    {
        abort_if($akun->role !== 'superadmin', 404);

        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => ['required', 'email', 'max:255']], [
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email belum benar. Contoh: nama@gmail.com',
        ]);

        $lama = (string) $akun->email;
        if ($lama === $data['email']) {
            return back()->with('sukses', 'Email tidak berubah.');
        }

        $akun->email = $data['email'];
        $akun->save();
        Verifikasi::cabutSemua($akun);

        $this->catat($akun, 'Email diubah', "Email: \"{$lama}\" → \"{$data['email']}\"");

        return back()->with('sukses', "Email {$akun->nama_lengkap} tersimpan. Mulai login berikutnya, kode dikirim ke email ini.");
    }

    // ===== Bantuan =====
    private function catat(User $akun, string $aksi, ?string $keterangan = null): void
    {
        $pelaku = auth()->user();

        UserLog::create([
            'user_id'             => $akun->id,
            'nama_saat_itu'       => $akun->nama_lengkap,
            'aksi'                => $aksi,
            'keterangan'          => $keterangan,
            'dilakukan_oleh_id'   => $pelaku->id,
            'dilakukan_oleh_nama' => $pelaku->nama_lengkap,
        ]);
    }
}