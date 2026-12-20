<?php

namespace App\Http\Controllers;

use App\Models\PengajuanData;
use App\Models\UserLog;
use App\Support\PerubahanData;
use App\Support\Verifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PermintaanDataController extends Controller
{
    // ===== Daftar permintaan: yang menunggu keputusan saya dan riwayat keputusan =====
    public function index()
    {
        $saya = auth()->user();

        $menunggu = PerubahanData::menungguUntuk($saya)->with('user')->orderBy('id')->get();

        $riwayat = PerubahanData::lingkup($saya)->where('status', '!=', 'menunggu')
            ->with('user')->orderByDesc('id')->paginate(10)->withQueryString();

        return view('permintaan.index', compact('menunggu', 'riwayat'));
    }

    // ===== Setujui: data akun berubah saat ini juga =====
    public function setujui(PengajuanData $pengajuan)
    {
        $saya = auth()->user();

        // Hasilnya pesan kesalahan, atau null kalau berhasil
        $galat = DB::transaction(function () use ($pengajuan, $saya) {
            $p = PengajuanData::lockForUpdate()->findOrFail($pengajuan->id);

            if (! $p->menunggu()) {
                return 'Pengajuan ini sudah diputuskan.';
            }

            $pengaju = $p->user;
            abort_unless(PerubahanData::boleh($saya, $pengaju), 403, 'Anda tidak berwenang memutuskan pengajuan ini.');

            $baru = $p->data_baru;

            // Data bisa saja sudah dipakai orang lain sejak pengajuan dibuat
            if ($pesan = PerubahanData::bentrok($pengaju, $baru)) {
                return $pesan . ' Tolak pengajuan ini atau minta pemilik akun mengajukan ulang.';
            }

            $sekarang = [];
            foreach (array_keys($baru) as $kolom) {
                $sekarang[$kolom] = $pengaju->{$kolom};
            }
            $emailBerubah = array_key_exists('email', $baru) && (string) $pengaju->email !== (string) $baru['email'];

            $pengaju->fill($baru);
            $pengaju->save();

            if ($emailBerubah) {
                Verifikasi::cabutSemua($pengaju);
            }

            $p->update([
                'status'               => 'disetujui',
                'diputuskan_oleh_id'   => $saya->id,
                'diputuskan_oleh_nama' => $saya->nama_lengkap,
                'diputuskan_pada'      => now(),
            ]);

            $this->catat($pengaju->id, $pengaju->nama_lengkap, 'Data diubah (pengajuan disetujui)', PerubahanData::ringkas($sekarang, $baru));

            return null;
        });

        if ($galat) {
            return back()->with('error', $galat);
        }

        return back()->with('sukses', 'Pengajuan disetujui. Data akun sudah diperbarui.');
    }

    // ===== Tolak (alasan wajib) =====
    public function tolak(Request $request, PengajuanData $pengajuan)
    {
        $saya = auth()->user();

        $data = $request->validate(
            ['alasan_tolak' => ['required', 'string', 'max:255']],
            ['alasan_tolak.required' => 'Alasan penolakan wajib diisi.', 'alasan_tolak.max' => 'Alasan penolakan maksimal 255 karakter.']
        );

        $galat = DB::transaction(function () use ($pengajuan, $saya, $data) {
            $p = PengajuanData::lockForUpdate()->findOrFail($pengajuan->id);

            if (! $p->menunggu()) {
                return 'Pengajuan ini sudah diputuskan.';
            }

            $pengaju = $p->user;
            abort_unless(PerubahanData::boleh($saya, $pengaju), 403, 'Anda tidak berwenang memutuskan pengajuan ini.');

            $alasan = trim($data['alasan_tolak']);

            $p->update([
                'status'               => 'ditolak',
                'alasan_tolak'         => $alasan,
                'diputuskan_oleh_id'   => $saya->id,
                'diputuskan_oleh_nama' => $saya->nama_lengkap,
                'diputuskan_pada'      => now(),
            ]);

            $this->catat($pengaju->id, $pengaju->nama_lengkap, 'Pengajuan perubahan data ditolak',
                'Alasan: ' . $alasan . '. Diajukan: ' . PerubahanData::ringkas($p->data_lama, $p->data_baru));

            return null;
        });

        if ($galat) {
            return back()->with('error', $galat);
        }

        return back()->with('sukses', 'Pengajuan ditolak. Alasannya terlihat oleh pemilik akun.');
    }

    // Riwayat dicatat atas nama akun pemilik data, pelakunya yang memutuskan
    private function catat(int $userId, string $namaSaatItu, string $aksi, ?string $keterangan): void
    {
        $pelaku = auth()->user();

        UserLog::create([
            'user_id'             => $userId,
            'nama_saat_itu'       => $namaSaatItu,
            'aksi'                => $aksi,
            'keterangan'          => $keterangan,
            'dilakukan_oleh_id'   => $pelaku->id,
            'dilakukan_oleh_nama' => $pelaku->nama_lengkap,
        ]);
    }
}
