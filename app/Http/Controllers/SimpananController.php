<?php

namespace App\Http\Controllers;

use App\Models\PenarikanSimpanan;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use App\Models\PinjamanCair;
use App\Support\Penagihan;
use App\Support\Potongan;
use App\Support\Simpanan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class SimpananController extends Controller
{
    // =====================================================
    //  INPUT SIMPANAN BULANAN (Wajib + SHR)
    // =====================================================
    public function bulanan(Request $request)
    {
        [$bulan, $tahun] = $this->periode($request);
        $masaDepan = $this->masaDepan($bulan, $tahun);

        $tersimpan = TransaksiSimpanan::whereIn('jenis', ['wajib', 'shr'])
            ->where('bulan', $bulan)->where('tahun', $tahun)
            ->get()->groupBy('user_id');

        $anggota = $this->anggotaPeriode($tersimpan->keys()->all());

        // Cicilan pinjaman hanya ikut dipotong untuk bulan berjalan
        $periodeIni = $this->periodeIni($bulan, $tahun);
        $tagihan = $periodeIni ? Potongan::semua() : [];
        $kosong = ['pokok' => 0, 'jasa' => 0, 'denda' => 0, 'total' => 0];

        $daftar = $anggota->map(function ($a) use ($tersimpan, $tagihan, $kosong) {
            $baris = $tersimpan->get($a->id);
            $wajib = $baris?->firstWhere('jenis', 'wajib');
            $shr   = $baris?->firstWhere('jenis', 'shr');

            $nominalWajib = $wajib->nominal ?? config('koperasi.nominal.wajib');
            $nominalShr   = $shr->nominal ?? config('koperasi.nominal.shr');

            // draft = belum pernah disimpan, bawaannya dianggap lunas
            $status = $baris === null ? 'draft' : ($baris->contains('status', 'belum') ? 'belum' : 'lunas');

            $pinjam = $tagihan[$a->id] ?? $kosong;

            return (object) [
                'id'        => $a->id,
                'nama'      => $a->nama_lengkap,
                'aktif'     => $a->status === 'aktif',
                'wajib'     => $nominalWajib,
                'shr'       => $nominalShr,
                'pokok'     => $pinjam['pokok'],
                'jasa'      => $pinjam['jasa'],
                'denda'     => $pinjam['denda'],
                'total'     => $nominalWajib + $nominalShr + $pinjam['total'],
                'status'    => $status,
                'dicentang' => $status !== 'belum',
            ];
        });

        $jumlah = [
            'lunas' => $daftar->where('status', 'lunas')->count(),
            'belum' => $daftar->where('status', 'belum')->count(),
            'draft' => $daftar->where('status', 'draft')->count(),
            'total' => $daftar->count(),
        ];
        $persen = $jumlah['total'] ? (int) round($jumlah['lunas'] / $jumlah['total'] * 100) : 0;
        $daftarTahun = range(now()->year, 2020);

        return view('simpanan.bulanan', compact('bulan', 'tahun', 'masaDepan', 'periodeIni', 'daftar', 'jumlah', 'persen', 'daftarTahun'));
    }

    public function simpanBulanan(Request $request)
    {
        [$bulan, $tahun] = $this->periode($request);

        if ($this->masaDepan($bulan, $tahun)) {
            return back()->with('error', 'Periode di masa depan belum bisa diinput.');
        }

        $lunasIds = array_map('intval', (array) $request->input('lunas', []));
        $pelaku = auth()->user();

        $idTersimpan = TransaksiSimpanan::whereIn('jenis', ['wajib', 'shr'])
            ->where('bulan', $bulan)->where('tahun', $tahun)
            ->pluck('user_id')->all();

        $anggota = $this->anggotaPeriode($idTersimpan);

        $lunas = 0;
        $belum = 0;
        $cicilanMasuk = 0;
        $cicilanRp = 0;
        $gagal = [];
        $periodeIni = $this->periodeIni($bulan, $tahun);
        $namaBulanIni = config('koperasi.nama_bulan')[$bulan];

        DB::transaction(function () use ($anggota, $lunasIds, $bulan, $tahun, $pelaku, $periodeIni, $namaBulanIni, &$lunas, &$belum, &$cicilanMasuk, &$cicilanRp, &$gagal) {
            foreach ($anggota as $a) {
                $status = in_array($a->id, $lunasIds, true) ? 'lunas' : 'belum';
                if ($status === 'lunas') {
                    $lunas++;
                } else {
                    $belum++;
                }

                foreach (['wajib', 'shr'] as $jenis) {
                    $baris = TransaksiSimpanan::firstOrNew([
                        'user_id' => $a->id,
                        'jenis'   => $jenis,
                        'bulan'   => $bulan,
                        'tahun'   => $tahun,
                    ]);

                    // Tidak ada perubahan, lewati
                    if ($baris->exists && $baris->status === $status) {
                        continue;
                    }

                    if (! $baris->exists) {
                        $baris->nama_anggota = $a->nama_lengkap;
                        $baris->nominal = config("koperasi.nominal.$jenis");
                    }

                    $baris->status = $status;
                    $baris->tanggal = $status === 'lunas' ? now()->toDateString() : null;
                    $baris->dicatat_oleh_id = $pelaku->id;
                    $baris->dicatat_oleh_nama = $pelaku->nama_lengkap;
                    $baris->save();
                }

                // Anggota yang dicentang lunas: cicilan pinjamannya ikut tercatat dibayar (potong gaji)
                if ($status === 'lunas' && $periodeIni) {
                    $daftarPinjaman = PinjamanCair::where('user_id', $a->id)->where('status', 'aktif')->get();

                    foreach ($daftarPinjaman as $p) {
                        $jumlah = Potongan::untukPinjaman($p)['total'];
                        if ($jumlah < 1) {
                            continue;
                        }

                        try {
                            Penagihan::bayar($p, $jumlah, today()->toDateString(), 'potong_gaji', "Potong gaji {$namaBulanIni} {$tahun}");
                            $cicilanMasuk++;
                            $cicilanRp += $jumlah;
                        } catch (RuntimeException $e) {
                            $gagal[] = $a->nama_lengkap . ': ' . $e->getMessage();
                        }
                    }
                }
            }
        });

        $namaBulan = config('koperasi.nama_bulan')[$bulan];

        $pesan = "Simpanan {$namaBulan} {$tahun} tersimpan: {$lunas} anggota lunas, {$belum} belum dibayar.";
        if ($cicilanMasuk > 0) {
            $pesan .= " Cicilan pinjaman tercatat untuk {$cicilanMasuk} pinjaman, total Rp " . number_format($cicilanRp, 0, ',', '.') . '.';
        }

        $balik = redirect()
            ->route('admin.simpanan-bulanan.index', ['bulan' => $bulan, 'tahun' => $tahun])
            ->with('sukses', $pesan);

        if ($gagal) {
            $balik->with('error', 'Sebagian cicilan gagal dicatat: ' . implode(' | ', $gagal));
        }

        return $balik;
    }

    // =====================================================
    //  SETOR SIMPANAN (Pokok dan Lainnya)
    // =====================================================
    public function setoran()
    {
        $daftarAnggota = Simpanan::daftarPilihan(false);

        $terbaru = TransaksiSimpanan::whereIn('jenis', ['pokok', 'sukarela'])
            ->orderByDesc('id')->limit(10)->get();

        return view('simpanan.setor', compact('daftarAnggota', 'terbaru'));
    }

    public function simpanSetoran(Request $request)
    {
        $data = $request->validate([
            'user_id'    => ['required', Rule::exists('users', 'id')->where('role', 'anggota')],
            'jenis'      => ['required', Rule::in(['pokok', 'sukarela'])],
            'nominal'    => ['required', 'integer', 'min:1', 'max:1000000000'],
            'tanggal'    => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'user_id.required'        => 'Pilih anggota terlebih dahulu.',
            'user_id.exists'          => 'Anggota tidak ditemukan.',
            'jenis.in'                => 'Jenis simpanan tidak valid.',
            'nominal.required'        => 'Nominal wajib diisi.',
            'nominal.integer'         => 'Nominal harus berupa angka bulat.',
            'nominal.min'             => 'Nominal minimal Rp 1.',
            'tanggal.required'        => 'Tanggal wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
        ]);

        $anggota = User::findOrFail($data['user_id']);

        if ($anggota->status !== 'aktif') {
            return back()->withInput()->with('error', 'Akun nonaktif tidak bisa menerima setoran.');
        }
        if ($data['jenis'] === 'pokok' && $anggota->saldoSimpanan()['pokok'] > 0) {
            return back()->withInput()->with('error', 'Anggota ini sudah memiliki Simpanan Pokok.');
        }

        $tgl = Carbon::parse($data['tanggal']);
        $pelaku = auth()->user();

        TransaksiSimpanan::create([
            'user_id'           => $anggota->id,
            'nama_anggota'      => $anggota->nama_lengkap,
            'jenis'             => $data['jenis'],
            'nominal'           => $data['nominal'],
            'bulan'             => $tgl->month,
            'tahun'             => $tgl->year,
            'tanggal'           => $tgl->toDateString(),
            'status'            => 'lunas',
            'keterangan'        => $data['keterangan'] ?? null,
            'dicatat_oleh_id'   => $pelaku->id,
            'dicatat_oleh_nama' => $pelaku->nama_lengkap,
        ]);

        $label = config('koperasi.jenis_simpanan')[$data['jenis']];

        return redirect()->route('admin.setoran.index')
            ->with('sukses', "{$label} {$anggota->nama_lengkap} sebesar Rp " . number_format($data['nominal'], 0, ',', '.') . ' berhasil dicatat.');
    }

    // =====================================================
    //  DATA SIMPANAN (rekap semua anggota)
    // =====================================================
    public function data(Request $request)
    {
        [$bulan, $tahun] = $this->periode($request);

        $jenis = $request->input('jenis');
        if (! in_array($jenis, Simpanan::JENIS, true)) {
            $jenis = null;
        }
        $cari = trim((string) $request->input('cari'));

        // Saldo dihitung sampai akhir bulan yang dipilih
        $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();
        $saldo = Simpanan::saldoSemua($tahun * 100 + $bulan, $akhirBulan);
        $kosong = array_fill_keys(Simpanan::JENIS, 0);

        $semua = User::where('role', 'anggota')->orderBy('nama_lengkap')->get()
            ->map(function ($a) use ($saldo, $kosong) {
                return (object) [
                    'id'    => $a->id,
                    'nama'  => $a->nama_lengkap,
                    'aktif' => $a->status === 'aktif',
                    'saldo' => $saldo[$a->id] ?? $kosong,
                ];
            });

        $totalJenis = [];
        foreach (Simpanan::JENIS as $j) {
            $totalJenis[$j] = $semua->sum(fn ($x) => $x->saldo[$j]);
        }

        $jenisTampil = $jenis ? [$jenis] : Simpanan::JENIS;

        $daftar = $semua->filter(function ($x) use ($cari, $jenis) {
            // Akun nonaktif yang sudah tidak punya saldo disembunyikan
            if (! $x->aktif && array_sum($x->saldo) === 0) {
                return false;
            }
            if ($jenis && $x->saldo[$jenis] <= 0) {
                return false;
            }
            if ($cari !== '' && mb_stripos($x->nama, $cari) === false) {
                return false;
            }

            return true;
        })->values();

        $daftarTahun = range(now()->year, 2020);

        return view('simpanan.data', compact(
            'bulan', 'tahun', 'jenis', 'cari', 'jenisTampil', 'totalJenis', 'daftar', 'daftarTahun'
        ));
    }

    public function detail(User $anggota)
    {
        abort_if($anggota->role !== 'anggota', 404);

        $saldo = $anggota->saldoSimpanan();
        $label = config('koperasi.jenis_singkat');
        $namaBulan = config('koperasi.nama_bulan');

        $riwayat = collect();

        foreach (TransaksiSimpanan::where('user_id', $anggota->id)->get() as $t) {
            $bulanan = in_array($t->jenis, ['wajib', 'shr'], true);
            $acuan = $bulanan
                ? Carbon::create($t->tahun, $t->bulan, 1)->endOfMonth()
                : ($t->tanggal ?? Carbon::create($t->tahun, $t->bulan, 1));

            $riwayat->push([
                'urut'      => $acuan->format('Y-m-d') . sprintf('%010d', $t->id),
                'waktu'     => $bulanan ? $namaBulan[$t->bulan] . ' ' . $t->tahun : $acuan->format('d/m/Y'),
                'tipe'      => $t->status === 'lunas' ? 'Setoran' : 'Belum dibayar',
                'jenis'     => $label[$t->jenis],
                'nominal'   => $t->nominal,
                'tanda'     => $t->status === 'lunas' ? '+' : '',
                'ket'       => $t->keterangan,
                'oleh'      => $t->dicatat_oleh_nama,
                'atas_nama' => $t->nama_anggota,
            ]);
        }

        foreach (PenarikanSimpanan::where('user_id', $anggota->id)->get() as $p) {
            $riwayat->push([
                'urut'      => $p->tanggal->format('Y-m-d') . sprintf('%010d', $p->id),
                'waktu'     => $p->tanggal->format('d/m/Y'),
                'tipe'      => 'Penarikan',
                'jenis'     => $label[$p->jenis],
                'nominal'   => $p->nominal,
                'tanda'     => '-',
                'ket'       => $p->keterangan,
                'oleh'      => $p->dicatat_oleh_nama,
                'atas_nama' => $p->nama_anggota,
            ]);
        }

        $riwayat = $riwayat->sortByDesc('urut')->values()->take(100);

        return view('simpanan.detail', compact('anggota', 'saldo', 'riwayat'));
    }

    // =====================================================
    //  BANTUAN
    // =====================================================
    private function periode(Request $request): array
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);

        if ($bulan < 1 || $bulan > 12) {
            $bulan = now()->month;
        }
        if ($tahun < 2020 || $tahun > now()->year) {
            $tahun = now()->year;
        }

        return [$bulan, $tahun];
    }

    private function periodeIni(int $bulan, int $tahun): bool
    {
        return $bulan === now()->month && $tahun === now()->year;
    }

    private function masaDepan(int $bulan, int $tahun): bool
    {
        return ($tahun * 100 + $bulan) > (now()->year * 100 + now()->month);
    }

    // Anggota aktif, ditambah yang sudah punya catatan di periode itu (walau sekarang nonaktif)
    private function anggotaPeriode(array $idTersimpan)
    {
        return User::where('role', 'anggota')
            ->where(function ($q) use ($idTersimpan) {
                $q->where('status', 'aktif')->orWhereIn('id', $idTersimpan);
            })
            ->orderBy('nama_lengkap')
            ->get();
    }
}
