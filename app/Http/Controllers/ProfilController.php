<?php

namespace App\Http\Controllers;

use App\Models\PengajuanData;
use App\Models\UserLog;
use App\Support\PerubahanData;
use App\Support\Verifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfilController extends Controller
{
    // ===== Halaman profil: satu halaman untuk semua peran =====
    // Isi: identitas, data pribadi (hanya dilihat), ganti password, perangkat tepercaya, riwayat akun sendiri.
    public function index(Request $request)
    {
        $u = auth()->user();

        $riwayat = UserLog::where('user_id', $u->id)->orderByDesc('id')->paginate(10)->withQueryString();
        $perangkat = Verifikasi::daftarPerangkat($u, $request);

        // Pengajuan perubahan data: yang sedang menunggu, tiga keputusan terakhir, dan apakah boleh mengajukan
        $pengajuanAktif = PengajuanData::where('user_id', $u->id)->where('status', 'menunggu')->latest('id')->first();
        $pengajuanRiwayat = PengajuanData::where('user_id', $u->id)->where('status', '!=', 'menunggu')
            ->orderByDesc('id')->limit(3)->get();
        $bisaAjukan = $u->isSuperadmin() ? PerubahanData::adaPasangan($u) : true;

        // Akun SuperAdmin diwariskan: sejak kapan pemegang sekarang memegangnya (serah terima terakhir)
        $pemegangSejak = $u->isSuperadmin()
            ? (UserLog::where('user_id', $u->id)->where('aksi', 'Serah terima akun')->latest('id')->value('created_at') ?? $u->created_at)
            : null;

        return view('profil.index', compact('u', 'riwayat', 'perangkat', 'pengajuanAktif', 'pengajuanRiwayat', 'bisaAjukan', 'pemegangSejak'));
    }

    // ===== Ganti password sendiri =====
    public function ubahPassword(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'max:50', 'confirmed'],
        ], [
            'password_lama.required'     => 'Password lama wajib diisi.',
            'password_baru.required'     => 'Password baru wajib diisi.',
            'password_baru.min'          => 'Password baru minimal 8 karakter.',
            'password_baru.max'          => 'Password baru maksimal 50 karakter.',
            'password_baru.confirmed'    => 'Ulangi password baru belum sama dengan password baru.',
        ]);

        if (! Hash::check($request->input('password_lama'), $user->password)) {
            return back()->withErrors(['password_lama' => 'Password lama salah.']);
        }

        if ($request->input('password_baru') === $request->input('password_lama')) {
            return back()->withErrors(['password_baru' => 'Password baru harus berbeda dari password lama.']);
        }

        // Password awal (No. HP) atau yang mudah ditebak tidak boleh dipakai lagi
        if (in_array($request->input('password_baru'), [(string) $user->no_hp, (string) $user->username], true)) {
            return back()->withErrors(['password_baru' => 'Password baru tidak boleh sama dengan No. HP atau username Anda.']);
        }

        $user->setPasswordBaru($request->input('password_baru'), false); // false: tidak lagi wajib ganti
        $user->save();

        $this->catat('Ganti password sendiri');

        return redirect()->route('profil.index')
            ->with('sukses', 'Password berhasil diganti. Pakai password baru saat masuk berikutnya.');
    }

    // ===== Cabut satu perangkat tepercaya =====
    public function cabutPerangkat(int $perangkat)
    {
        if (! Verifikasi::cabutPerangkat(auth()->user(), $perangkat)) {
            return redirect()->route('profil.index')->with('error', 'Perangkat tidak ditemukan atau sudah dicabut.');
        }

        $this->catat('Perangkat tepercaya dicabut');

        return redirect()->route('profil.index')
            ->with('sukses', 'Perangkat dicabut. Masuk dari perangkat itu lagi akan meminta kode verifikasi.');
    }

    // ===== Cabut semua perangkat tepercaya =====
    public function cabutSemuaPerangkat()
    {
        $jumlah = Verifikasi::cabutSemuaPerangkat(auth()->user());

        if ($jumlah === 0) {
            return redirect()->route('profil.index')->with('error', 'Tidak ada perangkat tepercaya yang perlu dicabut.');
        }

        $this->catat('Semua perangkat tepercaya dicabut', "{$jumlah} perangkat.");

        return redirect()->route('profil.index')
            ->with('sukses', 'Semua perangkat dicabut. Masuk berikutnya akan meminta kode verifikasi.');
    }

    // ===== Ajukan perubahan data akun =====
    public function ajukanPerubahan(Request $request)
    {
        $u = auth()->user();

        // Rapikan isian dulu (No. HP jadi angka saja, email huruf kecil, dst), baru diperiksa
        $request->merge(PerubahanData::bersihkan($request->all()));

        $data = $request->validateWithBag('pengajuan', [
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nip'          => ['nullable', 'string', 'max:30'],
            'no_hp'        => ['required', 'digits_between:9,15'],
            'email'        => [config('koperasi.email_wajib') ? 'required' : 'nullable', 'email', 'max:255'],
            'alasan'       => ['nullable', 'string', 'max:255'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'no_hp.required'        => 'No. HP wajib diisi.',
            'no_hp.digits_between'  => 'No. HP harus berupa angka, 9 sampai 15 digit.',
            'email.required'        => 'Email wajib diisi.',
            'email.email'           => 'Format email belum benar. Contoh: nama@gmail.com',
            'alasan.max'            => 'Alasan maksimal 255 karakter.',
        ]);

        $gagal = fn (string $pesan) => back()->withErrors(['umum' => $pesan], 'pengajuan')->withInput();

        if (PengajuanData::where('user_id', $u->id)->where('status', 'menunggu')->exists()) {
            return $gagal('Masih ada pengajuan yang menunggu keputusan. Batalkan dulu kalau ingin membuat yang baru.');
        }
        if ($u->isSuperadmin() && ! PerubahanData::adaPasangan($u)) {
            return $gagal('Belum ada SuperAdmin aktif lain yang bisa menyetujui, jadi pengajuan belum bisa dibuat.');
        }
        if ($u->isAdmin() && filled($u->email) && blank($data['email'] ?? null)) {
            return $gagal('Email akun pengurus tidak boleh dikosongkan.');
        }

        $selisih = PerubahanData::selisih($u, $data);
        if (! $selisih) {
            return $gagal('Belum ada data yang berubah dari data sekarang.');
        }

        $baru = array_map(fn ($x) => $x['baru'], $selisih);
        $lama = array_map(fn ($x) => $x['lama'], $selisih);

        if ($pesan = PerubahanData::bentrok($u, $baru)) {
            return $gagal($pesan);
        }

        $alasan = trim((string) ($data['alasan'] ?? ''));

        PengajuanData::create([
            'user_id'   => $u->id,
            'data_lama' => $lama,
            'data_baru' => $baru,
            'alasan'    => $alasan !== '' ? $alasan : null,
            'status'    => 'menunggu',
        ]);

        $this->catat('Mengajukan perubahan data', PerubahanData::ringkas($lama, $baru));

        return redirect()->route('profil.index')
            ->with('sukses', 'Pengajuan terkirim. Data berubah setelah disetujui ' . PerubahanData::penyetuju($u) . '.');
    }

    // ===== Batalkan pengajuan yang masih menunggu =====
    public function batalkanPengajuan(PengajuanData $pengajuan)
    {
        $u = auth()->user();

        abort_if((int) $pengajuan->user_id !== (int) $u->id, 404);

        if (! $pengajuan->menunggu()) {
            return redirect()->route('profil.index')->with('error', 'Pengajuan ini sudah diputuskan, jadi tidak bisa dibatalkan.');
        }

        $pengajuan->update(['status' => 'dibatalkan', 'diputuskan_pada' => now()]);

        $this->catat('Pengajuan perubahan data dibatalkan', PerubahanData::ringkas($pengajuan->data_lama, $pengajuan->data_baru));

        return redirect()->route('profil.index')->with('sukses', 'Pengajuan dibatalkan.');
    }

    // ===== Catatan riwayat akun (isi password tidak pernah dicatat) =====
    private function catat(string $aksi, ?string $keterangan = null): void
    {
        $user = auth()->user();

        UserLog::create([
            'user_id'             => $user->id,
            'nama_saat_itu'       => $user->nama_lengkap,
            'aksi'                => $aksi,
            'keterangan'          => $keterangan,
            'dilakukan_oleh_id'   => $user->id,
            'dilakukan_oleh_nama' => $user->nama_lengkap,
        ]);
    }
}
