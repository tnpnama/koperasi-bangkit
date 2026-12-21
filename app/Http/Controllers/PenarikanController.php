<?php

namespace App\Http\Controllers;

use App\Models\PenarikanSimpanan;
use App\Models\User;
use App\Support\Simpanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PenarikanController extends Controller
{
    public function index(Request $request)
    {
        // Akun nonaktif ikut ditampilkan, karena saldonya mungkin belum ditarik
        $daftarAnggota = Simpanan::daftarPilihan(true);

        $terpilihId = $request->integer('anggota') ?: null;

        $terbaru = PenarikanSimpanan::orderByDesc('tanggal')->orderByDesc('id')->limit(300)->get();

        return view('simpanan.tarik', compact('daftarAnggota', 'terbaru', 'terpilihId'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id'    => ['required', Rule::exists('users', 'id')->where('role', 'anggota')],
            'jenis'      => ['required', Rule::in(Simpanan::JENIS)],
            'nominal'    => ['required', 'integer', 'min:1', 'max:1000000000'],
            'tanggal'    => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'user_id.required'        => 'Pilih anggota terlebih dahulu.',
            'user_id.exists'          => 'Anggota tidak ditemukan.',
            'jenis.required'          => 'Pilih jenis simpanan yang ditarik.',
            'jenis.in'                => 'Jenis simpanan tidak valid.',
            'nominal.required'        => 'Jumlah penarikan wajib diisi.',
            'nominal.integer'         => 'Jumlah penarikan harus berupa angka bulat.',
            'nominal.min'             => 'Jumlah penarikan minimal Rp 1.',
            'tanggal.required'        => 'Tanggal wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'keterangan.required'     => 'Alasan penarikan wajib diisi.',
        ]);

        $pelaku = auth()->user();
        $label = config('koperasi.jenis_simpanan')[$data['jenis']];

        try {
            $anggota = DB::transaction(function () use ($data, $pelaku, $label) {
                // Kunci baris anggota agar dua penarikan bersamaan tidak lolos bersamaan
                $anggota = User::whereKey($data['user_id'])->lockForUpdate()->firstOrFail();
                $saldo = $anggota->saldoSimpanan()[$data['jenis']];

                if ($data['nominal'] > $saldo) {
                    throw new \RuntimeException(
                        "Saldo {$label} {$anggota->nama_lengkap} hanya Rp "
                        . number_format(max($saldo, 0), 0, ',', '.') . '. Penarikan melebihi saldo.'
                    );
                }

                PenarikanSimpanan::create([
                    'user_id'           => $anggota->id,
                    'nama_anggota'      => $anggota->nama_lengkap,
                    'jenis'             => $data['jenis'],
                    'nominal'           => $data['nominal'],
                    'tanggal'           => $data['tanggal'],
                    'keterangan'        => $data['keterangan'],
                    'dicatat_oleh_id'   => $pelaku->id,
                    'dicatat_oleh_nama' => $pelaku->nama_lengkap,
                ]);

                return $anggota;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.penarikan.index')
            ->with('sukses', "Penarikan {$label} {$anggota->nama_lengkap} sebesar Rp "
                . number_format($data['nominal'], 0, ',', '.') . ' berhasil dicatat.');
    }
}