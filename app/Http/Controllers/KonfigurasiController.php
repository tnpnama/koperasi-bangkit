<?php

namespace App\Http\Controllers;

use App\Models\KategoriDana;
use App\Models\LogKonfigurasi;
use App\Models\PembayaranPinjaman;
use App\Models\PeriodeShu;
use App\Models\PinjamanCair;
use App\Models\TransaksiSimpanan;
use App\Support\Konfigurasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KonfigurasiController extends Controller
{
    // ===== Halaman pengaturan =====
    public function index()
    {
        $grup = [];
        foreach (Konfigurasi::DAFTAR as $kunci => $d) {
            $grup[$d['grup']][$kunci] = $d + ['tampil' => Konfigurasi::tampil($d['tipe'], Konfigurasi::nilai($kunci))];
        }

        $terakhir = DB::table('konfigurasi')->whereNotNull('updated_at')->orderByDesc('updated_at')->first();
        $terakhirTeks = $terakhir
            ? ($terakhir->diubah_oleh_nama ?: '-') . ', ' . Carbon::parse($terakhir->updated_at)->format('d/m/Y H:i')
            : null;

        $berjalan = PeriodeShu::berjalan();

        return view('konfigurasi.atur', [
            'grup'         => $grup,
            'terakhirTeks' => $terakhirTeks,
            'kategori'     => KategoriDana::orderBy('arah')->orderBy('nama')->get(),
            'pakai'        => \App\Models\TransaksiDana::selectRaw('kategori_id, COUNT(*) as n')->groupBy('kategori_id')->pluck('n', 'kategori_id'),
            'periode'      => PeriodeShu::orderByDesc('mulai')->orderByDesc('id')->get(),
            'berjalan'     => $berjalan,
            'mulaiTerendah' => ($akhir = PeriodeShu::where('status', 'ditutup')->max('selesai')) ? Carbon::parse($akhir)->addDay()->startOfMonth() : null,
            'riwayat'      => LogKonfigurasi::orderByDesc('id')->limit(30)->get(),
            'adaTransaksi' => $this->adaTransaksi(),
        ]);
    }

    // Modal awal mengubah Neraca bulan-bulan lalu, jadi setelah ada transaksi perubahannya wajib beralasan
    private function adaTransaksi(): bool
    {
        return TransaksiSimpanan::query()->exists() || PinjamanCair::query()->exists() || PembayaranPinjaman::query()->exists();
    }

    // ===== Simpan pengaturan utama =====
    public function update(Request $request)
    {
        $request->merge(Konfigurasi::bersihkanSemua($request));
        $data = $request->validate(Konfigurasi::aturan() + ['alasan' => ['nullable', 'string', 'max:255']], Konfigurasi::pesan());

        if ($data['pinjaman_min'] > $data['pinjaman_maks']) {
            return back()->withInput()->withErrors([
                'pinjaman_min' => 'Nominal pinjaman minimal tidak boleh lebih besar dari nominal maksimal.',
            ]);
        }

        // Daftar yang berubah dihitung dulu supaya alasan bisa diminta sebelum apa pun disimpan
        $ubah = [];
        foreach (Konfigurasi::DAFTAR as $kunci => $d) {
            $lama = Konfigurasi::ubahTipe($d['tipe'], (string) Konfigurasi::nilai($kunci));
            $baru = Konfigurasi::ubahTipe($d['tipe'], (string) $data[$kunci]);

            if ((string) $lama !== (string) $baru) {
                $ubah[$kunci] = [$d, $lama, $baru];
            }
        }

        if (isset($ubah['modal_awal']) && $this->adaTransaksi() && trim((string) ($data['alasan'] ?? '')) === '') {
            return back()->withInput()->withErrors([
                'alasan' => 'Mengubah modal awal ikut mengubah Neraca bulan-bulan sebelumnya. Isi alasannya (minimal 5 huruf).',
            ]);
        }
        if (isset($ubah['modal_awal']) && $this->adaTransaksi() && mb_strlen(trim((string) ($data['alasan'] ?? ''))) < 5) {
            return back()->withInput()->withErrors(['alasan' => 'Alasan minimal 5 huruf.']);
        }

        if (! $ubah) {
            return redirect()->route('admin.konfigurasi.index')->with('sukses', 'Tidak ada yang berubah.');
        }

        $pelaku = auth()->user();

        DB::transaction(function () use ($ubah, $pelaku, $data) {
            foreach ($ubah as $kunci => [$d, $lama, $baru]) {
                DB::table('konfigurasi')->updateOrInsert(
                    ['kunci' => $kunci],
                    ['nilai' => (string) $baru, 'diubah_oleh_nama' => $pelaku->nama_lengkap, 'updated_at' => now()]
                );

                LogKonfigurasi::create([
                    'label' => $d['label'],
                    'nilai_lama' => Konfigurasi::tampil($d['tipe'], $lama),
                    'nilai_baru' => Konfigurasi::tampil($d['tipe'], $baru),
                    'alasan' => $kunci === 'modal_awal' ? trim((string) ($data['alasan'] ?? '')) ?: null : null,
                    'diubah_oleh_nama' => $pelaku->nama_lengkap,
                    'created_at' => now(),
                ]);
            }
        });

        return redirect()->route('admin.konfigurasi.index')
            ->with('sukses', 'Pengaturan tersimpan. Yang diubah: ' . implode(', ', array_map(fn ($u) => $u[0]['label'], $ubah)) . '.');
    }

    // ===== Kategori biaya dan pemasukan lain =====
    public function kategoriSimpan(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
            'arah' => ['required', Rule::in(['masuk', 'keluar'])],
        ], ['nama.required' => 'Nama kategori wajib diisi.', 'nama.max' => 'Nama kategori maksimal 60 huruf.', 'arah.required' => 'Pilih pemasukan atau biaya.']);

        $nama = trim($data['nama']);
        if (KategoriDana::where('arah', $data['arah'])->where('nama', $nama)->exists()) {
            return back()->withInput()->with('tab', 'kategori')->with('error', "Kategori \"{$nama}\" sudah ada.");
        }

        KategoriDana::create(['nama' => $nama, 'arah' => $data['arah'], 'aktif' => true]);
        $this->catat('Kategori ' . ($data['arah'] === 'masuk' ? 'pemasukan' : 'biaya') . ' ditambah', null, $nama);

        return redirect()->route('admin.konfigurasi.index')->with('tab', 'kategori')->with('sukses', "Kategori \"{$nama}\" ditambahkan.");
    }

    public function kategoriUbah(Request $request, KategoriDana $kategori)
    {
        $data = $request->validate(['nama' => ['required', 'string', 'max:60']], ['nama.required' => 'Nama kategori wajib diisi.']);
        $nama = trim($data['nama']);

        if (KategoriDana::where('arah', $kategori->arah)->where('nama', $nama)->where('id', '!=', $kategori->id)->exists()) {
            return back()->with('tab', 'kategori')->with('error', "Kategori \"{$nama}\" sudah ada.");
        }

        $lama = $kategori->nama;
        $kategori->update(['nama' => $nama]);
        $this->catat('Nama kategori diubah', $lama, $nama);

        return redirect()->route('admin.konfigurasi.index')->with('tab', 'kategori')->with('sukses', 'Nama kategori diubah. Catatan lama tetap memakai nama saat dicatat.');
    }

    public function kategoriAktif(KategoriDana $kategori)
    {
        $kategori->update(['aktif' => ! $kategori->aktif]);
        $this->catat('Kategori ' . ($kategori->aktif ? 'diaktifkan' : 'dinonaktifkan'), null, $kategori->nama);

        return redirect()->route('admin.konfigurasi.index')->with('tab', 'kategori')
            ->with('sukses', "Kategori \"{$kategori->nama}\" " . ($kategori->aktif ? 'diaktifkan.' : 'dinonaktifkan. Tidak muncul lagi di pilihan, catatan lama tetap ada.'));
    }

    // ===== Awal periode SHU yang sedang berjalan =====
    public function periodeUbah(Request $request)
    {
        $data = $request->validate(['mulai' => ['required', 'date_format:Y-m']], ['mulai.required' => 'Pilih bulan awal periode.', 'mulai.date_format' => 'Bulan awal tidak valid.']);

        $periode = PeriodeShu::berjalan();
        $mulai = Carbon::createFromFormat('Y-m-d', $data['mulai'] . '-01')->startOfDay();
        $akhir = PeriodeShu::where('status', 'ditutup')->max('selesai');

        if ($akhir && $mulai->lte(Carbon::parse($akhir))) {
            return back()->with('tab', 'shu')->with('error', 'Awal periode harus setelah periode yang sudah ditutup (' . Carbon::parse($akhir)->format('d/m/Y') . ').');
        }
        if ($mulai->gt(now())) {
            return back()->with('tab', 'shu')->with('error', 'Awal periode tidak boleh di masa depan.');
        }

        $lama = $periode->mulai->format('m/Y');
        $periode->update(['mulai' => $mulai->toDateString(), 'nama' => 'Periode ' . $mulai->year]);
        $this->catat('Awal periode SHU berjalan', $lama, $mulai->format('m/Y'));

        return redirect()->route('admin.konfigurasi.index')->with('tab', 'shu')->with('sukses', 'Awal periode SHU diubah.');
    }

    private function catat(string $label, ?string $lama, ?string $baru): void
    {
        LogKonfigurasi::create([
            'label' => $label, 'nilai_lama' => $lama, 'nilai_baru' => $baru,
            'diubah_oleh_nama' => auth()->user()->nama_lengkap, 'created_at' => now(),
        ]);
    }
}
