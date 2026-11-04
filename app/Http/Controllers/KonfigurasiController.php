<?php

namespace App\Http\Controllers;

use App\Support\Konfigurasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        return view('konfigurasi.atur', compact('grup', 'terakhirTeks'));
    }

    // ===== Simpan =====
    public function update(Request $request)
    {
        $request->merge(Konfigurasi::bersihkanSemua($request));
        $data = $request->validate(Konfigurasi::aturan(), Konfigurasi::pesan());

        if ($data['pinjaman_min'] > $data['pinjaman_maks']) {
            return back()->withInput()->withErrors([
                'pinjaman_min' => 'Nominal pinjaman minimal tidak boleh lebih besar dari nominal maksimal.',
            ]);
        }

        $pelaku = auth()->user();
        $berubah = [];

        DB::transaction(function () use ($data, $pelaku, &$berubah) {
            foreach (Konfigurasi::DAFTAR as $kunci => $d) {
                $lama = Konfigurasi::ubahTipe($d['tipe'], (string) Konfigurasi::nilai($kunci));
                $baru = Konfigurasi::ubahTipe($d['tipe'], (string) $data[$kunci]);

                if ((string) $lama === (string) $baru) {
                    continue;
                }

                DB::table('konfigurasi')->updateOrInsert(
                    ['kunci' => $kunci],
                    [
                        'nilai'            => (string) $baru,
                        'diubah_oleh_nama' => $pelaku->nama_lengkap,
                        'updated_at'       => now(),
                    ]
                );

                $berubah[] = $d['label'];
            }
        });

        if (! $berubah) {
            return redirect()->route('admin.konfigurasi.index')
                ->with('sukses', 'Tidak ada yang berubah.');
        }

        return redirect()->route('admin.konfigurasi.index')
            ->with('sukses', 'Pengaturan tersimpan. Yang diubah: ' . implode(', ', $berubah) . '.');
    }
}