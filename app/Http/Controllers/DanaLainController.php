<?php

namespace App\Http\Controllers;

use App\Models\KategoriDana;
use App\Models\TransaksiDana;
use App\Support\Neraca;
use App\Support\Pinjaman;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Biaya operasional dan pemasukan lain. Catatan yang salah dibatalkan dengan alasan, tidak dihapus. */
class DanaLainController extends Controller
{
    public function index(Request $request)
    {
        [$bulan, $tahun] = Neraca::periode($request);
        $awal = Carbon::create($tahun, $bulan, 1);

        $daftar = TransaksiDana::whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('tanggal')->orderByDesc('id')->get();

        $sah = $daftar->whereNull('dibatalkan_pada');

        return view('dana-lain.index', [
            'bulan' => $bulan, 'tahun' => $tahun, 'daftarTahun' => range(now()->year, 2020),
            'daftar' => $daftar,
            'totalMasuk' => (int) $sah->where('arah', 'masuk')->sum('jumlah'),
            'totalBiaya' => (int) $sah->where('arah', 'keluar')->sum('jumlah'),
            'kategori' => KategoriDana::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['jumlah' => Pinjaman::angka($request->input('jumlah'))]);

        $data = $request->validate([
            'tanggal'     => ['required', 'date', 'before_or_equal:today', 'after_or_equal:2020-01-01'],
            'arah'        => ['required', Rule::in(['masuk', 'keluar'])],
            'kategori_id' => ['required', 'integer'],
            'jumlah'      => ['required', 'integer', 'min:1', 'max:100000000000'],
            'keterangan'  => ['required', 'string', 'max:255'],
        ], [
            'tanggal.required'        => 'Tanggal wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'arah.required'           => 'Pilih pemasukan atau biaya.',
            'kategori_id.required'    => 'Pilih kategori.',
            'jumlah.required'         => 'Jumlah wajib diisi.',
            'jumlah.min'              => 'Jumlah minimal Rp 1.',
            'keterangan.required'     => 'Keterangan wajib diisi supaya mudah ditelusuri.',
        ]);

        $kategori = KategoriDana::where('aktif', true)->where('arah', $data['arah'])->find($data['kategori_id']);
        if (! $kategori) {
            return back()->withInput()->withErrors(['kategori_id' => 'Kategori tidak ditemukan atau sudah dinonaktifkan.'])->with('buka_modal', 'modalTambah');
        }

        $pelaku = auth()->user();
        TransaksiDana::create([
            'tanggal' => $data['tanggal'], 'arah' => $data['arah'], 'kategori_id' => $kategori->id, 'kategori_nama' => $kategori->nama,
            'jumlah' => $data['jumlah'], 'keterangan' => trim($data['keterangan']),
            'dicatat_oleh_id' => $pelaku->id, 'dicatat_oleh_nama' => $pelaku->nama_lengkap,
        ]);

        $t = Carbon::parse($data['tanggal']);

        return redirect()->route('admin.neraca.dana-lain', ['bulan' => $t->month, 'tahun' => $t->year])
            ->with('sukses', ($data['arah'] === 'masuk' ? 'Pemasukan' : 'Biaya') . ' tersimpan: ' . $kategori->nama . ', Rp ' . number_format($data['jumlah'], 0, ',', '.') . '.');
    }

    public function batalkan(Request $request, TransaksiDana $dana)
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:255']], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min'      => 'Alasan pembatalan minimal 5 huruf.',
        ]);

        if ($dana->batal()) {
            return back()->with('error', 'Catatan ini sudah dibatalkan sebelumnya.');
        }

        $dana->update([
            'dibatalkan_pada' => now(), 'dibatalkan_oleh_nama' => auth()->user()->nama_lengkap, 'alasan_batal' => trim($data['alasan']),
        ]);

        return back()->with('sukses', 'Catatan dibatalkan. Kas dan Neraca sudah dihitung ulang tanpa catatan ini.');
    }
}
