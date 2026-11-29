<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserLog;
use App\Support\Verifikasi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnggotaController extends Controller
{
    // ===== Daftar anggota =====
    public function index(Request $request)
    {
        $query = User::where('role', 'anggota');

        if ($cari = $request->input('cari')) {
            $query->where(function ($q) use ($cari) {
                $q->where('nama_lengkap', 'like', "%{$cari}%")
                  ->orWhere('nip', 'like', "%{$cari}%");
            });
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Jabatan boleh dipilih lebih dari satu
        $jabatanDipilih = array_values(array_intersect(
            config('koperasi.jabatan'),
            (array) $request->input('jabatan', [])
        ));
        if ($jabatanDipilih) {
            $query->whereIn('jabatan', $jabatanDipilih);
        }

        $anggota = $query->orderBy('nama_lengkap')->paginate(10)->withQueryString();

        $daftarJabatan = config('koperasi.jabatan');
        $total = User::where('role', 'anggota')->count();

        return view('anggota.index', compact('anggota', 'daftarJabatan', 'jabatanDipilih', 'total'));
    }

    // ===== Tambah =====
    public function create()
    {
        return view('anggota.form', ['anggota' => new User(['jabatan' => 'Anggota'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $anggota = new User($data);
        $anggota->role = 'anggota';
        $anggota->is_admin = false;
        $anggota->status = 'aktif';
        $anggota->setPasswordBaru($data['no_hp']); // password awal = No. HP
        $anggota->save();

        $this->catat($anggota, 'Akun dibuat', 'Password awal disamakan dengan No. HP.');

        return redirect()->route('admin.anggota.show', $anggota)
            ->with('sukses', 'Anggota berhasil ditambahkan. Password awal sama dengan No. HP.');
    }

    // ===== Detail =====
    public function show(User $anggota)
    {
        $this->pastikanAnggota($anggota);

        $riwayat = UserLog::where('user_id', $anggota->id)->orderByDesc('id')->get();
        $passwordAsli = $anggota->getPasswordAsli();

        return view('anggota.detail', compact('anggota', 'riwayat', 'passwordAsli'));
    }

    // ===== Edit =====
    public function edit(User $anggota)
    {
        $this->pastikanAnggota($anggota);

        return view('anggota.form', compact('anggota'));
    }

    public function update(Request $request, User $anggota)
    {
        $this->pastikanAnggota($anggota);
        $data = $this->validasi($request, $anggota);

        // Catat apa saja yang berubah
        $label = [
            'nama_lengkap' => 'Nama',
            'username'     => 'Username',
            'nip'          => 'NIP',
            'no_hp'        => 'No. HP',
            'email'        => 'Email',
            'jabatan'      => 'Jabatan',
        ];
        $perubahan = [];
        foreach ($label as $kolom => $nama) {
            $lama = (string) $anggota->{$kolom};
            $baru = (string) ($data[$kolom] ?? '');
            if ($lama !== $baru) {
                $perubahan[] = "{$nama}: \"{$lama}\" → \"{$baru}\"";
            }
        }

        // Email diganti: perangkat tepercaya dan kode lama tidak berlaku lagi
        $emailBerubah = (string) $anggota->email !== (string) ($data['email'] ?? '');

        $anggota->fill($data);

        $resetPw = $request->boolean('reset_password');
        if ($resetPw) {
            $anggota->setPasswordBaru($data['no_hp']);
        }
        $anggota->save();

        if ($emailBerubah) {
            Verifikasi::cabutSemua($anggota);
        }

        if ($perubahan) {
            $this->catat($anggota, 'Data diubah', implode('; ', $perubahan));
        }
        if ($resetPw) {
            $this->catat($anggota, 'Password direset', 'Password disamakan dengan No. HP.');
        }

        return redirect()->route('admin.anggota.show', $anggota)
            ->with('sukses', 'Data anggota berhasil diperbarui.');
    }

    // ===== Nonaktifkan (wajib pilih alasan) =====
    public function nonaktifkan(Request $request, User $anggota)
    {
        $this->pastikanAnggota($anggota);

        if ($anggota->id === auth()->id()) {
            return back()->with('error', 'Anda tidak bisa menonaktifkan akun Anda sendiri.');
        }

        $alasan  = $request->input('alasan');
        $catatan = mb_substr(trim((string) $request->input('catatan')), 0, 255);

        if (! in_array($alasan, config('koperasi.alasan_nonaktif'), true)) {
            return back()->with('error', 'Pilih alasan penonaktifan terlebih dahulu.');
        }
        if ($alasan === 'Lainnya' && $catatan === '') {
            return back()->with('error', 'Alasan "Lainnya" wajib dijelaskan pada kolom catatan.');
        }

        $dulunyaAdmin = $anggota->is_admin;

        $anggota->status = 'nonaktif';
        $anggota->is_admin = false; // akun nonaktif tidak boleh tetap berstatus Admin
        $anggota->save();

        $keterangan = "Alasan: {$alasan}" . ($catatan !== '' ? ". Catatan: {$catatan}" : '');
        $this->catat($anggota, 'Akun dinonaktifkan', $keterangan);

        if ($dulunyaAdmin) {
            $this->catat($anggota, 'Status Admin dicopot', 'Otomatis, karena akun dinonaktifkan.');
        }

        return back()->with('sukses', 'Akun berhasil dinonaktifkan.');
    }

    // ===== Aktifkan kembali =====
    public function aktifkan(User $anggota)
    {
        $this->pastikanAnggota($anggota);

        $anggota->status = 'aktif';
        $anggota->save();

        $this->catat($anggota, 'Akun diaktifkan');

        return back()->with('sukses', 'Akun berhasil diaktifkan kembali.');
    }

    // ===== Reset password =====
    public function resetPassword(User $anggota)
    {
        $this->pastikanAnggota($anggota);

        $anggota->setPasswordBaru($anggota->no_hp);
        $anggota->save();

        $this->catat($anggota, 'Password direset', 'Password disamakan dengan No. HP.');

        return back()->with('sukses', 'Password berhasil direset menjadi sama dengan No. HP.');
    }

    // ===== Bantuan =====
    private function validasi(Request $request, ?User $anggota = null): array
    {
        // Buang spasi/strip dari No. HP, sisakan angka saja
        $request->merge(['no_hp' => preg_replace('/\D+/', '', (string) $request->input('no_hp'))]);

        // Email: huruf kecil, dan kosong dianggap tidak diisi
        $email = strtolower(trim((string) $request->input('email')));
        $request->merge(['email' => $email === '' ? null : $email]);

        return $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username'     => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($anggota?->id)],
            'nip'          => ['nullable', 'string', 'max:30'],
            'no_hp'        => ['required', 'digits_between:9,15'],
            'email'        => ['nullable', 'email', 'max:255'],
            'jabatan'      => ['required', Rule::in(config('koperasi.jabatan'))],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'username.required'     => 'Username wajib diisi.',
            'username.unique'       => 'Username ini sudah dipakai akun lain.',
            'no_hp.required'        => 'No. HP wajib diisi.',
            'no_hp.digits_between'  => 'No. HP harus berupa angka, 9 sampai 15 digit.',
            'email.email'           => 'Format email belum benar. Contoh: nama@gmail.com',
            'jabatan.required'      => 'Jabatan wajib dipilih.',
            'jabatan.in'            => 'Jabatan yang dipilih tidak valid.',
        ]);
    }

    private function pastikanAnggota(User $user): void
    {
        abort_if($user->role !== 'anggota', 404);
    }

    private function catat(User $anggota, string $aksi, ?string $keterangan = null): void
    {
        $pelaku = auth()->user();

        UserLog::create([
            'user_id'             => $anggota->id,
            'nama_saat_itu'       => $anggota->nama_lengkap,
            'aksi'                => $aksi,
            'keterangan'          => $keterangan,
            'dilakukan_oleh_id'   => $pelaku->id,
            'dilakukan_oleh_nama' => $pelaku->nama_lengkap,
        ]);
    }
}