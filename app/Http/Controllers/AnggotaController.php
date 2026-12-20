<?php

namespace App\Http\Controllers;

use App\Models\PengajuanData;
use App\Models\User;
use App\Models\UserLog;
use App\Support\SyaratNonaktif;
use App\Support\UrutTabel;
use App\Support\Verifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Kelola Data Anggota: daftar, tambah, ubah data, reset password, nonaktifkan dan aktifkan akun ANGGOTA.
 * Akun SuperAdmin dikelola di Kelola Akun. Akun Admin hanya bisa dikelola SuperAdmin.
 * Data milik sendiri diubah lewat Profil (pengajuan perubahan data).
 */
class AnggotaController extends Controller
{
    // ===== Daftar anggota (tab Aktif dan Nonaktif) =====
    public function index(Request $request)
    {
        $tab = $request->input('tab') === 'nonaktif' ? 'nonaktif' : 'aktif';

        $query = User::where('role', 'anggota')->where('status', $tab);

        if ($cari = trim((string) $request->input('cari'))) {
            $query->where(function ($q) use ($cari) {
                $q->where('nama_lengkap', 'like', "%{$cari}%")
                  ->orWhere('nip', 'like', "%{$cari}%");
            });
        }

        // Jabatan boleh dipilih lebih dari satu
        $jabatanDipilih = array_values(array_intersect(
            config('koperasi.jabatan'),
            (array) $request->input('jabatan', [])
        ));
        if ($jabatanDipilih) {
            $query->whereIn('jabatan', $jabatanDipilih);
        }

        // Urutan lewat klik judul kolom. Bawaan: Admin menurut jabatan, lalu anggota A-Z.
        [$urut, $arah] = UrutTabel::terapkan($query, $request, [
            'nama'    => fn ($q, $a) => $q->orderByRaw("LOWER(nama_lengkap) {$a}"),
            'nip'     => fn ($q, $a) => UrutTabel::angkaTeks($q, 'nip', $a),
            'jabatan' => fn ($q, $a) => $q->urutanHierarki($a),
            'no_hp'   => fn ($q, $a) => UrutTabel::angkaTeks($q, 'no_hp', $a),
        ], 'jabatan');

        $anggota = $query->paginate(10)->withQueryString();

        // Di tab Nonaktif: kapan dan kenapa dinonaktifkan (dari riwayat akun)
        $infoNonaktif = $tab === 'nonaktif'
            ? UserLog::whereIn('user_id', $anggota->pluck('id'))->where('aksi', 'Akun dinonaktifkan')
                ->orderBy('id')->get()->keyBy('user_id')
            : collect();

        $daftarJabatan = config('koperasi.jabatan');
        $jumlah = [
            'aktif'    => User::where('role', 'anggota')->where('status', 'aktif')->count(),
            'nonaktif' => User::where('role', 'anggota')->where('status', 'nonaktif')->count(),
        ];

        return view('anggota.index', compact('anggota', 'daftarJabatan', 'jabatanDipilih', 'tab', 'urut', 'arah', 'jumlah', 'infoNonaktif'));
    }

    // ===== Tambah =====
    public function create()
    {
        return view('anggota.form', ['anggota' => new User]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $anggota = new User($data);
        $anggota->role = 'anggota';
        $anggota->jabatan = 'Anggota'; // jabatan pengurus diberikan saat dijadikan Admin
        $anggota->is_admin = false;
        $anggota->status = 'aktif';
        $anggota->setPasswordBaru($data['no_hp'], true); // password awal = No. HP, wajib diganti saat login pertama
        $anggota->save();

        $this->catat($anggota, 'Akun dibuat', 'Password awal disamakan dengan No. HP.');

        return redirect()->route('admin.anggota.show', $anggota)
            ->with('sukses', 'Anggota berhasil ditambahkan. Password awal sama dengan No. HP, dan wajib diganti saat login pertama.');
    }

    // ===== Detail =====
    public function show(User $anggota)
    {
        $this->pastikanAnggota($anggota);

        $saya = auth()->user();
        $bolehKelola = $anggota->bolehDikelolaOleh($saya);
        $riwayat = UserLog::where('user_id', $anggota->id)->orderByDesc('id')->get();
        $syarat = $anggota->isAktif() && $bolehKelola ? SyaratNonaktif::periksa($anggota) : null;
        $infoNonaktif = $anggota->isAktif() ? null : UserLog::where('user_id', $anggota->id)->where('aksi', 'Akun dinonaktifkan')->latest('id')->first();

        return view('anggota.detail', compact('anggota', 'riwayat', 'bolehKelola', 'syarat', 'infoNonaktif'));
    }

    // ===== Edit =====
    public function edit(User $anggota)
    {
        $this->pastikanBolehKelola($anggota);

        return view('anggota.form', compact('anggota'));
    }

    public function update(Request $request, User $anggota)
    {
        $this->pastikanBolehKelola($anggota);
        $data = $this->validasi($request, $anggota);

        // Catat apa saja yang berubah
        $label = [
            'nama_lengkap' => 'Nama',
            'username'     => 'Username',
            'nip'          => 'NIP',
            'no_hp'        => 'No. HP',
            'email'        => 'Email',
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
        $anggota->save();

        if ($emailBerubah) {
            Verifikasi::cabutSemua($anggota);
        }
        if ($perubahan) {
            $this->catat($anggota, 'Data diubah', implode('; ', $perubahan));
        }

        return redirect()->route('admin.anggota.show', $anggota)
            ->with('sukses', 'Data anggota berhasil diperbarui.');
    }

    // ===== Nonaktifkan: semua kewajiban harus sudah nol, dan alasan wajib dipilih =====
    public function nonaktifkan(Request $request, User $anggota)
    {
        $this->pastikanBolehKelola($anggota);

        if (! $anggota->isAktif()) {
            return back()->with('error', 'Akun ini sudah nonaktif.');
        }

        $alasan  = $request->input('alasan');
        $catatan = mb_substr(trim((string) $request->input('catatan')), 0, 255);

        if (! in_array($alasan, config('koperasi.alasan_nonaktif'), true)) {
            return back()->with('error', 'Pilih alasan penonaktifan terlebih dahulu.');
        }
        if ($alasan === 'Lainnya' && $catatan === '') {
            return back()->with('error', 'Alasan "Lainnya" wajib dijelaskan pada kolom catatan.');
        }

        // Simpanan harus sudah ditarik semua, pinjaman sudah lunas, dan tidak ada yang tertunggak
        $cek = SyaratNonaktif::periksa($anggota);
        if (! $cek['ok']) {
            return back()->with('error', 'Akun belum bisa dinonaktifkan. ' . SyaratNonaktif::alasanGagal($cek));
        }

        $jabatanLama = $anggota->jabatan;
        $dulunyaAdmin = $anggota->is_admin;

        DB::transaction(function () use ($anggota, $alasan, $catatan, $jabatanLama, $dulunyaAdmin) {
            $anggota->status = 'nonaktif';
            $anggota->is_admin = false; // akun nonaktif tidak boleh tetap berstatus Admin
            $anggota->jabatan = 'Anggota';
            $anggota->save();

            // Keluarkan dari semua perangkat dan batalkan pengajuan perubahan data yang masih menunggu
            DB::table('sessions')->where('user_id', $anggota->id)->delete();
            Verifikasi::cabutSemua($anggota);
            PengajuanData::where('user_id', $anggota->id)->where('status', 'menunggu')
                ->update(['status' => 'dibatalkan', 'diputuskan_pada' => now()]);

            $keterangan = "Alasan: {$alasan}" . ($catatan !== '' ? ". Catatan: {$catatan}" : '');
            $this->catat($anggota, 'Akun dinonaktifkan', $keterangan);

            if ($dulunyaAdmin) {
                $this->catat($anggota, 'Status Admin dicopot', "Otomatis, karena akun dinonaktifkan. Jabatan saat itu: {$jabatanLama}.");
            }
        });

        return back()->with('sukses', 'Akun berhasil dinonaktifkan.');
    }

    // ===== Aktifkan kembali (untuk orang yang sama) =====
    public function aktifkan(User $anggota)
    {
        $this->pastikanBolehKelola($anggota);

        $anggota->status = 'aktif';
        $anggota->save();

        $this->catat($anggota, 'Akun diaktifkan');

        return back()->with('sukses', 'Akun berhasil diaktifkan kembali.');
    }

    // ===== Reset password: kembali ke No. HP dan wajib diganti saat login pertama =====
    public function resetPassword(User $anggota)
    {
        $this->pastikanBolehKelola($anggota);

        $anggota->setPasswordBaru($anggota->no_hp, true);
        $anggota->save();

        // Yang sedang login dengan password lama dikeluarkan
        DB::table('sessions')->where('user_id', $anggota->id)->delete();

        $this->catat($anggota, 'Password direset', 'Password disamakan dengan No. HP. Wajib diganti saat login pertama.');

        return back()->with('sukses', 'Password direset menjadi sama dengan No. HP. Pemilik akun wajib menggantinya saat masuk.');
    }

    // ===== Bantuan =====
    private function validasi(Request $request, ?User $anggota = null): array
    {
        // Buang spasi/strip dari No. HP, sisakan angka saja
        $request->merge(['no_hp' => preg_replace('/\D+/', '', (string) $request->input('no_hp'))]);

        // Email: huruf kecil, dan kosong dianggap tidak diisi
        $email = strtolower(trim((string) $request->input('email')));
        $request->merge(['email' => $email === '' ? null : $email]);

        // NIP, No. HP, dan email tidak boleh sama dengan anggota lain, termasuk akun yang sudah nonaktif
        $unikAnggota = fn (string $kolom) => Rule::unique('users', $kolom)
            ->where(fn ($q) => $q->where('role', 'anggota'))
            ->ignore($anggota?->id);

        return $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'username'     => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($anggota?->id)],
            'nip'          => ['nullable', 'string', 'max:30', $unikAnggota('nip')],
            'no_hp'        => ['required', 'digits_between:9,15', $unikAnggota('no_hp')],
            'email'        => [config('koperasi.email_wajib') ? 'required' : 'nullable', 'email', 'max:255', $unikAnggota('email')],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'username.required'     => 'Username wajib diisi.',
            'username.unique'       => 'Username ini sudah dipakai akun lain.',
            'nip.unique'            => 'NIP ini sudah dipakai anggota lain, termasuk akun nonaktif. Kalau orangnya sama, aktifkan kembali akun lamanya.',
            'no_hp.required'        => 'No. HP wajib diisi.',
            'no_hp.digits_between'  => 'No. HP harus berupa angka, 9 sampai 15 digit.',
            'no_hp.unique'          => 'No. HP ini sudah dipakai anggota lain, termasuk akun nonaktif. Kalau orangnya sama, aktifkan kembali akun lamanya.',
            'email.required'        => 'Email wajib diisi.',
            'email.email'           => 'Format email belum benar. Contoh: nama@gmail.com',
            'email.unique'          => 'Email ini sudah dipakai anggota lain, termasuk akun nonaktif. Kalau orangnya sama, aktifkan kembali akun lamanya.',
        ]);
    }

    private function pastikanAnggota(User $user): void
    {
        abort_if($user->role !== 'anggota', 404);
    }

    // Admin hanya mengurus anggota biasa. Akun Admin oleh SuperAdmin. Akun sendiri lewat Profil.
    private function pastikanBolehKelola(User $anggota): void
    {
        $this->pastikanAnggota($anggota);

        if ($anggota->bolehDikelolaOleh(auth()->user())) {
            return;
        }

        abort(403, (int) $anggota->id === (int) auth()->id()
            ? 'Data akun Anda sendiri diubah lewat halaman Profil (Ajukan Perubahan Data).'
            : 'Akun Admin hanya bisa dikelola oleh SuperAdmin.');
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
