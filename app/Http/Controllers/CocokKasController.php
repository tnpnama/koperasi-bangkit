<?php

namespace App\Http\Controllers;

use App\Models\CocokKas;
use App\Support\Keuangan;
use App\Support\Pinjaman;
use Illuminate\Http\Request;

/**
 * Cocokkan Kas: bendahara mengisi uang yang benar-benar ada (tunai dan rekening),
 * sistem menunjukkan selisihnya dengan kas menurut catatan. Hanya menyimpan hasil pengecekan.
 */
class CocokKasController extends Controller
{
    // Kas menurut sistem pada satu tanggal (untuk pratinjau di jendela isian)
    public function kas(Request $request)
    {
        $tanggal = (string) $request->input('tanggal');
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) && strtotime($tanggal) !== false && $tanggal <= today()->toDateString(), 422);

        return response()->json(['kas' => Keuangan::kasSampai($tanggal)]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'tunai' => Pinjaman::angka($request->input('tunai')),
            'bank'  => Pinjaman::angka($request->input('bank')),
        ]);

        $data = $request->validate([
            'tanggal'    => ['required', 'date', 'before_or_equal:today'],
            'tunai'      => ['required', 'integer', 'min:0', 'max:100000000000'],
            'bank'       => ['required', 'integer', 'min:0', 'max:100000000000'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.required'        => 'Tanggal wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'tunai.required'          => 'Jumlah uang tunai wajib diisi (isi 0 kalau tidak ada).',
            'bank.required'           => 'Saldo rekening wajib diisi (isi 0 kalau tidak ada).',
        ]);

        $kas = Keuangan::kasSampai($data['tanggal']);
        $selisih = ($data['tunai'] + $data['bank']) - $kas;

        if ($selisih !== 0 && trim((string) ($data['keterangan'] ?? '')) === '') {
            return back()->withInput()->withErrors(['keterangan' => 'Ada selisih, jadi keterangan wajib diisi (misalnya dugaan penyebabnya).'])
                ->with('buka_modal', 'modalCocok');
        }

        $pelaku = auth()->user();
        CocokKas::create([
            'tanggal' => $data['tanggal'], 'kas_sistem' => $kas, 'tunai' => $data['tunai'], 'bank' => $data['bank'],
            'selisih' => $selisih, 'keterangan' => $data['keterangan'] ?? null,
            'dicatat_oleh_id' => $pelaku->id, 'dicatat_oleh_nama' => $pelaku->nama_lengkap,
        ]);

        $pesan = $selisih === 0
            ? 'Kas cocok. Uang yang ada sama dengan catatan sistem.'
            : 'Hasil pengecekan tersimpan. Ada selisih Rp ' . number_format(abs($selisih), 0, ',', '.') . ($selisih > 0 ? ' (uang lebih banyak dari catatan).' : ' (uang lebih sedikit dari catatan).');

        return redirect()->route('admin.neraca.index')->with($selisih === 0 ? 'sukses' : 'peringatan', $pesan);
    }
}
