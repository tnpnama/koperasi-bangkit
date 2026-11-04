<?php

namespace App\Http\Controllers;

use App\Models\PenarikanSimpanan;
use App\Models\PinjamanCair;
use App\Models\TransaksiSimpanan;
use App\Support\Penagihan;
use App\Support\Simpanan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class RiwayatController extends Controller
{
    private const PER_HALAMAN = 15;

    public function index(Request $request)
    {
        $user = auth()->user();
        $tampil = $request->input('tampil') === 'pinjaman' ? 'pinjaman' : 'simpanan';

        $data = ['tampil' => $tampil];

        if ($tampil === 'simpanan') {
            $jenis = $request->input('jenis');
            if (! in_array($jenis, Simpanan::JENIS, true)) {
                $jenis = null;
            }

            $data['jenis'] = $jenis;
            $data['daftar'] = $this->riwayatSimpanan($request, $jenis);
            $data['saldo'] = $user->saldoSimpanan();
        } else {
            $pinjaman = PinjamanCair::with(['cicilan', 'pembayaran'])
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->get();

            $data['pinjaman'] = $pinjaman;
            $data['ringkasan'] = $pinjaman->mapWithKeys(
                fn ($p) => [$p->id => $p->status === 'aktif' ? Penagihan::pratinjau($p, today()) : null]
            )->all();
        }

        return view('riwayat.index', $data);
    }

    private function riwayatSimpanan(Request $request, ?string $jenisDipilih): LengthAwarePaginator
    {
        $user = auth()->user();
        $label = config('koperasi.jenis_singkat');
        $namaBulan = config('koperasi.nama_bulan');

        $riwayat = collect();

        foreach (TransaksiSimpanan::where('user_id', $user->id)->get() as $t) {
            if ($jenisDipilih && $t->jenis !== $jenisDipilih) {
                continue;
            }

            $bulanan = in_array($t->jenis, ['wajib', 'shr'], true);
            $acuan = $bulanan
                ? Carbon::create($t->tahun, $t->bulan, 1)->endOfMonth()
                : ($t->tanggal ?? Carbon::create($t->tahun, $t->bulan, 1));

            $riwayat->push([
                'urut'    => $acuan->format('Y-m-d') . sprintf('%010d', $t->id),
                'waktu'   => $bulanan ? $namaBulan[$t->bulan] . ' ' . $t->tahun : $acuan->format('d/m/Y'),
                'tipe'    => $t->status === 'lunas' ? 'Setoran' : 'Belum dibayar',
                'jenis'   => $label[$t->jenis],
                'nominal' => $t->nominal,
                'tanda'   => $t->status === 'lunas' ? '+' : '',
                'ket'     => $t->keterangan,
            ]);
        }

        foreach (PenarikanSimpanan::where('user_id', $user->id)->get() as $p) {
            if ($jenisDipilih && $p->jenis !== $jenisDipilih) {
                continue;
            }

            $riwayat->push([
                'urut'    => $p->tanggal->format('Y-m-d') . sprintf('%010d', $p->id),
                'waktu'   => $p->tanggal->format('d/m/Y'),
                'tipe'    => 'Penarikan',
                'jenis'   => $label[$p->jenis],
                'nominal' => $p->nominal,
                'tanda'   => '-',
                'ket'     => $p->keterangan,
            ]);
        }

        $riwayat = $riwayat->sortByDesc('urut')->values();
        $halaman = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $riwayat->forPage($halaman, self::PER_HALAMAN)->values(),
            $riwayat->count(),
            self::PER_HALAMAN,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }
}
