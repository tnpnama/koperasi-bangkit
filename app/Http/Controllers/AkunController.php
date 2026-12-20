<?php

namespace App\Http\Controllers;

use App\Models\PengajuanData;
use App\Models\User;
use App\Models\UserLog;
use App\Support\UrutTabel;
use App\Support\Verifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Kelola Akun Pengguna (khusus SuperAdmin): hak akses dan kepengurusan.
 *   - jadikan Admin (dengan jabatan), ubah jabatan, copot Admin
 *   - reset password Admin dan SuperAdmin
 *   - Serah Terima akun SuperAdmin ke pemegang berikutnya
 * Data anggota dan penonaktifan akun ada di Kelola Data Anggota.
 */
class AkunController extends Controller
{
    // ===== Daftar semua akun =====
    public function index(Request $request)
    {
        $query = User::query();

        if ($cari = trim((string) $request->input('cari'))) {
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

        if (in_array($request->input('status'), ['aktif', 'nonaktif'], true)) {
            $query->where('status', $request->input('status'));
        }

        // Akun yang belum punya email (login tanpa kode)
        $kosongEmail = fn ($q) => $q->whereNull('email')->orWhere('email', '');
        if ($request->input('email') === 'kosong') {
            $query->where($kosongEmail);
        }

        // Urutan lewat klik judul kolom. Bawaan: SuperAdmin, Admin menurut jabatan, lalu anggota A-Z.
        [$urut, $arah] = UrutTabel::terapkan($query, $request, [
            'nama'     => fn ($q, $a) => $q->orderByRaw("LOWER(nama_lengkap) {$a}"),
            'username' => fn ($q, $a) => $q->orderByRaw("LOWER(username) {$a}"),
            'email'    => function ($q, $a) {
                UrutTabel::kosongDiBawah($q, 'email');
                $q->orderByRaw("LOWER(email) {$a}");
            },
            'role'     => fn ($q, $a) => $q->urutanHierarki($a),
            'status'   => fn ($q, $a) => $q->orderBy('status', $a),
        ], 'role');

        $akun = $query->paginate(10)->withQueryString();

        $jumlah = [
            'superadmin' => User::where('role', 'superadmin')->count(),
            'admin'      => User::where('role', 'anggota')->where('is_admin', true)->where('status', 'aktif')->count(),
            'anggota'    => User::where('role', 'anggota')->where('status', 'aktif')->count(),
        ];

        $tanpaEmail = User::where('status', 'aktif')->where($kosongEmail)->count();

        // Jabatan tunggal yang sudah dipegang Admin aktif: [jabatan => id pemegang, ...] dan [jabatan => nama pemegang]
        $pemegang = User::where('is_admin', true)->where('status', 'aktif')
            ->whereIn('jabatan', config('koperasi.jabatan_tunggal'))->get();
        $jabatanTerpakai = $pemegang->pluck('id', 'jabatan')->all();
        $namaPemegang = $pemegang->pluck('nama_lengkap', 'jabatan')->all();

        return view('akun.index', compact('akun', 'jumlah', 'tanpaEmail', 'urut', 'arah', 'jabatanTerpakai', 'namaPemegang'));
    }

    // ===== Jadikan Admin (jabatan wajib dipilih) =====
    public function jadikanAdmin(Request $request, User $akun)
    {
        abort_if($akun->role !== 'anggota', 404);

        if (! $akun->isAktif()) {
            return back()->with('error', 'Akun nonaktif tidak bisa dijadikan Admin. Aktifkan dulu akunnya.');
        }
        if ($akun->is_admin) {
            return back()->with('error', 'Akun ini sudah berstatus Admin.');
        }

        $data = $this->validasiJabatan($request);

        if ($galat = $this->galatJabatan($akun, $data['jabatan'], true)) {
            return back()->with('error', $galat);
        }

        $akun->is_admin = true;
        $akun->jabatan = $data['jabatan'];
        $akun->save();

        $this->catat($akun, 'Dijadikan Admin', $this->keterangan("Jabatan: {$data['jabatan']}", $data['catatan'] ?? ''));

        return back()->with('sukses', "{$akun->nama_lengkap} sekarang berstatus Admin dengan jabatan {$data['jabatan']}.");
    }

    // ===== Ubah jabatan Admin =====
    public function ubahJabatan(Request $request, User $akun)
    {
        abort_if($akun->role !== 'anggota' || ! $akun->is_admin, 404);

        $data = $this->validasiJabatan($request);
        $lama = $akun->jabatan;

        if ($lama === $data['jabatan']) {
            return back()->with('sukses', 'Jabatan tidak berubah.');
        }
        if ($galat = $this->galatJabatan($akun, $data['jabatan'], false)) {
            return back()->with('error', $galat);
        }

        $akun->jabatan = $data['jabatan'];
        $akun->save();

        $this->catat($akun, 'Jabatan diubah', $this->keterangan("Jabatan: \"{$lama}\" → \"{$data['jabatan']}\"", $data['catatan'] ?? ''));

        return back()->with('sukses', "Jabatan {$akun->nama_lengkap} sekarang {$data['jabatan']}.");
    }

    // ===== Copot Admin: kembali menjadi anggota biasa =====
    public function copotAdmin(Request $request, User $akun)
    {
        abort_if($akun->role !== 'anggota', 404);

        if (! $akun->is_admin) {
            return back()->with('error', 'Akun ini bukan Admin.');
        }

        $jabatanLama = $akun->jabatan;
        $catatan = mb_substr(trim((string) $request->input('catatan')), 0, 255);

        $akun->is_admin = false;
        $akun->jabatan = 'Anggota';
        $akun->save();

        $this->catat($akun, 'Status Admin dicopot', $this->keterangan("Jabatan saat itu: {$jabatanLama}", $catatan));

        return back()->with('sukses', "Status Admin {$akun->nama_lengkap} sudah dicopot.");
    }

    // ===== Reset password Admin atau SuperAdmin lain =====
    public function resetPassword(User $akun)
    {
        $saya = auth()->user();

        $sah = ($akun->role === 'superadmin' && (int) $akun->id !== (int) $saya->id)
            || ($akun->role === 'anggota' && $akun->is_admin);
        abort_unless($sah, 403, 'Password akun ini tidak bisa direset dari sini.');

        $akun->setPasswordBaru($akun->no_hp, true);
        $akun->save();

        // Yang sedang login dengan password lama dikeluarkan
        DB::table('sessions')->where('user_id', $akun->id)->delete();

        $this->catat($akun, 'Password direset', 'Password disamakan dengan No. HP. Wajib diganti saat login pertama.');

        return back()->with('sukses', "Password {$akun->nama_lengkap} direset menjadi sama dengan No. HP. Wajib diganti saat masuk.");
    }

    // ===== Serah Terima akun SuperAdmin ke pemegang berikutnya =====
    // Dilakukan SuperAdmin LAIN (bukan pemegang akunnya), dengan konfirmasi password pelaku.
    public function serahTerima(Request $request, User $akun)
    {
        $saya = auth()->user();

        abort_unless($akun->role === 'superadmin', 404);
        abort_if((int) $akun->id === (int) $saya->id, 403, 'Akun Anda sendiri diserahterimakan oleh SuperAdmin lain.');

        $request->merge([
            'no_hp' => preg_replace('/\D+/', '', (string) $request->input('no_hp')),
            'email' => ($e = strtolower(trim((string) $request->input('email')))) === '' ? null : $e,
        ]);

        $data = $request->validate([
            'password_konfirmasi' => ['required', 'string'],
            'nama_lengkap'        => ['required', 'string', 'max:255'],
            'nip'                 => ['nullable', 'string', 'max:30'],
            'no_hp'               => ['required', 'digits_between:9,15'],
            'email'               => [config('koperasi.email_wajib') ? 'required' : 'nullable', 'email', 'max:255'],
            'catatan'             => ['nullable', 'string', 'max:255'],
        ], [
            'password_konfirmasi.required' => 'Masukkan password Anda untuk konfirmasi.',
            'nama_lengkap.required'        => 'Nama pemegang baru wajib diisi.',
            'no_hp.required'               => 'No. HP pemegang baru wajib diisi.',
            'no_hp.digits_between'         => 'No. HP harus berupa angka, 9 sampai 15 digit.',
            'email.required'               => 'Email pemegang baru wajib diisi.',
            'email.email'                  => 'Format email belum benar. Contoh: nama@gmail.com',
        ]);

        if (! Hash::check($data['password_konfirmasi'], $saya->password)) {
            return back()->with('error', 'Serah terima dibatalkan: password konfirmasi salah.');
        }

        $nip = trim((string) ($data['nip'] ?? ''));
        $baru = [
            'nama_lengkap' => trim((string) preg_replace('/\s+/u', ' ', $data['nama_lengkap'])),
            'nip'          => $nip === '' ? null : $nip,
            'no_hp'        => $data['no_hp'],
            'email'        => $data['email'] ?? null,
        ];

        // Data pemegang lama disimpan di riwayat sebelum diganti
        $lama = $this->ringkasPemegang($akun->nama_lengkap, $akun->nip, $akun->no_hp, $akun->email);
        $kepada = $this->ringkasPemegang($baru['nama_lengkap'], $baru['nip'], $baru['no_hp'], $baru['email']);

        DB::transaction(function () use ($akun, $baru, $lama, $kepada, $data) {
            $akun->fill($baru);
            $akun->setPasswordBaru($baru['no_hp'], true);
            $akun->remember_token = Str::random(60);
            $akun->save();

            // Pemegang lama tidak boleh lagi masuk dengan cara apa pun
            DB::table('sessions')->where('user_id', $akun->id)->delete();
            Verifikasi::cabutSemua($akun);
            PengajuanData::where('user_id', $akun->id)->where('status', 'menunggu')
                ->update(['status' => 'dibatalkan', 'diputuskan_pada' => now()]);

            $this->catat($akun, 'Serah terima akun', $this->keterangan("Dari: {$lama}. Kepada: {$kepada}", $data['catatan'] ?? ''));
        });

        return back()->with('sukses', "Serah terima selesai. Pemegang baru masuk dengan username {$akun->username} dan password sama dengan No. HP-nya, lalu wajib menggantinya.");
    }

    // ===== Bantuan =====
    private function validasiJabatan(Request $request): array
    {
        return $request->validate([
            'jabatan' => ['required', Rule::in(config('koperasi.jabatan_pengurus'))],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'jabatan.required' => 'Jabatan wajib dipilih.',
            'jabatan.in'       => 'Jabatan yang dipilih tidak valid.',
        ]);
    }

    // Pesan galat kalau jabatan tidak bisa diberikan ke akun ini, atau null kalau aman
    private function galatJabatan(User $akun, string $jabatan, bool $akanJadiAdmin): ?string
    {
        if ($akanJadiAdmin && config('koperasi.email_wajib') && ! $akun->punyaEmail()) {
            return 'Isi email akun ini dulu (di Kelola Data Anggota) sebelum dijadikan Admin.';
        }

        if (in_array($jabatan, config('koperasi.jabatan_tunggal'), true)) {
            $pemegang = User::where('is_admin', true)->where('status', 'aktif')
                ->where('jabatan', $jabatan)->where('id', '!=', $akun->id)->first();

            if ($pemegang) {
                return "Jabatan {$jabatan} sudah dipegang {$pemegang->nama_lengkap}. Ubah atau copot jabatan itu dulu.";
            }
        }

        return null;
    }

    private function ringkasPemegang(?string $nama, ?string $nip, ?string $noHp, ?string $email): string
    {
        return $nama . ' (NIP: ' . ($nip ?: '-') . ', HP: ' . ($noHp ?: '-') . ', email: ' . ($email ?: '-') . ')';
    }

    private function keterangan(string $isi, string $catatan): string
    {
        $catatan = mb_substr(trim($catatan), 0, 255);

        return $isi . ($catatan !== '' ? ". Catatan: {$catatan}" : '');
    }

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
