<?php

namespace App\Http\Controllers;

use App\Models\PembayaranPinjaman;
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
    //  INPUT SIMPANAN BULANAN (Wajib + SHR + cicilan pinjaman Bulanan)
    //
    //  Rekap potong gaji bulanan. Status tiap anggota:
    //    draft = belum pernah disimpan (bawaannya tercentang)
    //    belum = sudah disimpan tapi belum dibayar (masih bisa diubah)
    //    lunas = terkunci, tidak bisa diubah lagi
    // =====================================================
    public function bulanan(Request $request)
    {
        [$bulan, $tahun] = $this->periode($request);
        $masaDepan = $this->masaDepan($bulan, $tahun);

        $tersimpan = TransaksiSimpanan::whereIn('jenis', ['wajib', 'shr'])
            ->where('bulan', $bulan)->where('tahun', $tahun)
            ->get()->groupBy('user_id');

        $anggota = $this->anggotaPeriode($tersimpan->keys()->all());

        // Cicilan pinjaman Bulanan hanya ikut dipotong untuk bulan berjalan
        $periodeIni = $this->periodeIni($bulan, $tahun);
        $tagihan = $periodeIni ? Potongan::semua() : [];
        $shrBawaan = $this->shrBulanLalu($anggota->pluck('id')->all(), $bulan, $tahun);
        $cicilanTercatat = $this->cicilanTercatat($bulan, $tahun);

        $daftar = $anggota->map(function ($a) use ($tersimpan, $tagihan, $shrBawaan, $cicilanTercatat) {
            $baris = $tersimpan->get($a->id);
            $wajib = $baris?->firstWhere('jenis', 'wajib');
            $shr   = $baris?->firstWhere('jenis', 'shr');

            $nominalWajib = (int) ($wajib->nominal ?? config('koperasi.nominal.wajib'));
            $nominalShr   = (int) ($shr->nominal ?? $shrBawaan[$a->id] ?? config('koperasi.nominal.shr'));

            $status = $baris === null ? 'draft' : ($baris->contains('status', 'belum') ? 'belum' : 'lunas');

            // Yang sudah lunas: tampilkan cicilan yang benar-benar tercatat. Yang belum: tagihan saat ini.
            $cicilan = $status === 'lunas'
                ? (int) ($cicilanTercatat[$a->id] ?? 0)
                : (int) ($tagihan[$a->id]['total'] ?? 0);

            return (object) [
                'id'        => $a->id,
                'nama'      => $a->nama_lengkap,
                'aktif'     => $a->status === 'aktif',
                'wajib'     => $nominalWajib,
                'shr'       => $nominalShr,
                'cicilan'   => $cicilan,
                'denda'     => $status === 'lunas' ? 0 : (int) ($tagihan[$a->id]['denda'] ?? 0),
                'total'     => $nominalWajib + $nominalShr + $cicilan,
                'status'    => $status,
                'terkunci'  => $status === 'lunas',
                'dicentang' => $status !== 'belum',
            ];
        })->values();

        $jumlah = [
            'lunas'     => $daftar->where('status', 'lunas')->count(),
            'belum'     => $daftar->where('status', 'belum')->count(),
            'draft'     => $daftar->where('status', 'draft')->count(),
            'total'     => $daftar->count(),
            'terkumpul' => (int) $daftar->where('status', 'lunas')->sum('total'),
        ];
        $jumlah['bisa_diubah'] = $jumlah['total'] - $jumlah['lunas'];
        $persen = $jumlah['total'] ? (int) floor($jumlah['lunas'] / $jumlah['total'] * 100) : 0;
        $daftarTahun = range(now()->year, 2020);

        // Panah bulan sebelumnya / berikutnya (null kalau sudah di ujung)
        $sebelumnya = $bulan === 1 ? [12, $tahun - 1] : [$bulan - 1, $tahun];
        $sebelumnya = $sebelumnya[1] < 2020 ? null : $sebelumnya;
        $berikutnya = $bulan === 12 ? [1, $tahun + 1] : [$bulan + 1, $tahun];
        $berikutnya = $this->masaDepan($berikutnya[0], $berikutnya[1]) ? null : $berikutnya;

        return view('simpanan.bulanan', compact(
            'bulan', 'tahun', 'masaDepan', 'periodeIni', 'daftar', 'jumlah', 'persen',
            'daftarTahun', 'sebelumnya', 'berikutnya'
        ));
    }

    public function simpanBulanan(Request $request)
    {
        [$bulan, $tahun] = $this->periode($request);

        if ($this->masaDepan($bulan, $tahun)) {
            return back()->with('error', 'Periode di masa depan belum bisa diinput.');
        }

        $lunasIds = array_map('intval', (array) $request->input('lunas', []));

        // Nominal SHR per anggota. Kosong = pakai nominal bawaan.
        $shrInput = [];
        foreach ((array) $request->input('shr', []) as $id => $nilai) {
            $angka = preg_replace('/\D/', '', (string) $nilai);
            if ($angka === '') {
                continue;
            }
            if (strlen($angka) > 10 || (int) $angka > 1000000000) {
                return back()->with('error', 'Nominal SHR terlalu besar. Maksimal Rp 1.000.000.000 per anggota.');
            }
            $shrInput[(int) $id] = (int) $angka;
        }

        $pelaku = auth()->user();
        $periodeIni = $this->periodeIni($bulan, $tahun);
        $namaBulan = config('koperasi.nama_bulan')[$bulan];
        $keterangan = $this->keteranganPotongan($bulan, $tahun);

        $lunas = 0;
        $belum = 0;
        $cicilanMasuk = 0;
        $cicilanRp = 0;
        $gagal = [];

        DB::transaction(function () use ($bulan, $tahun, $lunasIds, $shrInput, $pelaku, $periodeIni, $keterangan, &$lunas, &$belum, &$cicilanMasuk, &$cicilanRp, &$gagal) {
            // Baca ulang dengan kunci, supaya klik ganda atau dua admin sekaligus tidak saling menimpa
            $tersimpan = TransaksiSimpanan::whereIn('jenis', ['wajib', 'shr'])
                ->where('bulan', $bulan)->where('tahun', $tahun)
                ->lockForUpdate()->get()->groupBy('user_id');

            $anggota = $this->anggotaPeriode($tersimpan->keys()->all());
            $shrBawaan = $this->shrBulanLalu($anggota->pluck('id')->all(), $bulan, $tahun);

            foreach ($anggota as $a) {
                $ada = $tersimpan->get($a->id);

                // Yang sudah lunas terkunci: diabaikan walau dikirim lewat form
                if ($ada && ! $ada->contains('status', 'belum')) {
                    continue;
                }

                $status = in_array($a->id, $lunasIds, true) ? 'lunas' : 'belum';

                // Cicilan pinjaman Bulanan ikut tercatat dibayar (potong gaji).
                // Kalau gagal, anggota tetap "belum" supaya bisa dicoba lagi, bukan terkunci tanpa cicilan.
                if ($status === 'lunas' && $periodeIni) {
                    $pinjaman = PinjamanCair::where('user_id', $a->id)
                        ->where('status', 'aktif')->where('jenis', 'bulanan')->get();

                    foreach ($pinjaman as $p) {
                        $jumlah = Potongan::untukPinjaman($p)['total'];
                        if ($jumlah < 1) {
                            continue;
                        }

                        try {
                            Penagihan::bayar($p, $jumlah, today()->toDateString(), 'potong_gaji', $keterangan);
                            $cicilanMasuk++;
                            $cicilanRp += $jumlah;
                        } catch (RuntimeException $e) {
                            $gagal[] = $a->nama_lengkap . ': ' . $e->getMessage();
                            $status = 'belum';
                        }
                    }
                }

                $status === 'lunas' ? $lunas++ : $belum++;

                foreach (['wajib', 'shr'] as $jenis) {
                    $baris = $ada?->firstWhere('jenis', $jenis) ?? new TransaksiSimpanan();

                    if (! $baris->exists) {
                        $baris->user_id = $a->id;
                        $baris->jenis = $jenis;
                        $baris->bulan = $bulan;
                        $baris->tahun = $tahun;
                        $baris->nama_anggota = $a->nama_lengkap;
                        $baris->nominal = $jenis === 'shr'
                            ? ($shrBawaan[$a->id] ?? config('koperasi.nominal.shr'))
                            : config('koperasi.nominal.wajib');
                    }

                    if ($jenis === 'shr' && isset($shrInput[$a->id])) {
                        $baris->nominal = $shrInput[$a->id];
                    }

                    $baris->status = $status;

                    // Tidak ada perubahan, lewati
                    if ($baris->exists && ! $baris->isDirty()) {
                        continue;
                    }

                    $baris->tanggal = $status === 'lunas' ? now()->toDateString() : null;
                    $baris->dicatat_oleh_id = $pelaku->id;
                    $baris->dicatat_oleh_nama = $pelaku->nama_lengkap;
                    $baris->save();
                }
            }
        });

        $pesan = "Simpanan {$namaBulan} {$tahun} tersimpan: {$lunas} anggota lunas, {$belum} belum dibayar.";
        if ($cicilanMasuk > 0) {
            $pesan .= " Cicilan pinjaman tercatat untuk {$cicilanMasuk} pinjaman, total Rp " . number_format($cicilanRp, 0, ',', '.') . '.';
        }

        $balik = redirect()
            ->route('admin.simpanan-bulanan.index', ['bulan' => $bulan, 'tahun' => $tahun])
            ->with('sukses', $pesan);

        if ($gagal) {
            $balik->with('error', 'Sebagian cicilan gagal dicatat, anggota terkait tetap "belum dibayar": ' . implode(' | ', $gagal));
        }

        return $balik;
    }

    // =====================================================
    //  SETOR SIMPANAN (Pokok dan Lainnya)
    // =====================================================
    public function setoran(Request $request)
    {
        $daftarAnggota = Simpanan::daftarPilihan(false);
        $terpilihId = $request->integer('anggota') ?: null;

        $terbaru = TransaksiSimpanan::whereIn('jenis', ['pokok', 'sukarela'])
            ->orderByDesc('tanggal')->orderByDesc('id')->limit(300)->get();

        return view('simpanan.setor', compact('daftarAnggota', 'terbaru', 'terpilihId'));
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

        $daftar = $semua->filter(function ($x) use ($jenis) {
            // Akun nonaktif yang sudah tidak punya saldo disembunyikan
            if (! $x->aktif && array_sum($x->saldo) === 0) {
                return false;
            }

            return ! ($jenis && $x->saldo[$jenis] <= 0);
        })->values();

        // Riwayat transaksi pada bulan yang dipilih (setoran lunas + penarikan)
        $label = config('koperasi.jenis_singkat');
        $riwayat = collect();

        $masuk = TransaksiSimpanan::where('status', 'lunas')->where('bulan', $bulan)->where('tahun', $tahun)
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis))->get();
        foreach ($masuk as $t) {
            $tgl = $t->tanggal ?? Carbon::create($tahun, $bulan, 1)->endOfMonth();
            $riwayat->push([
                'urut' => $tgl->format('Y-m-d') . sprintf('%010d', $t->id),
                'tgl' => $tgl->format('d/m/Y'), 'user_id' => $t->user_id, 'nama' => $t->nama_anggota,
                'jenis' => $label[$t->jenis], 'tipe' => 'Setoran', 'nominal' => $t->nominal,
                'ket' => $t->keterangan, 'oleh' => $t->dicatat_oleh_nama,
            ]);
        }

        $keluar = PenarikanSimpanan::whereYear('tanggal', $tahun)->whereMonth('tanggal', $bulan)
            ->when($jenis, fn ($q) => $q->where('jenis', $jenis))->get();
        foreach ($keluar as $p) {
            $riwayat->push([
                'urut' => $p->tanggal->format('Y-m-d') . sprintf('%010d', $p->id),
                'tgl' => $p->tanggal->format('d/m/Y'), 'user_id' => $p->user_id, 'nama' => $p->nama_anggota,
                'jenis' => $label[$p->jenis], 'tipe' => 'Penarikan', 'nominal' => $p->nominal,
                'ket' => $p->keterangan, 'oleh' => $p->dicatat_oleh_nama,
            ]);
        }
        $riwayat = $riwayat->sortByDesc('urut')->values();

        $daftarTahun = range(now()->year, 2020);
        $sebelumnya = ($tahun * 100 + $bulan) > 202001
            ? [$bulan === 1 ? 12 : $bulan - 1, $bulan === 1 ? $tahun - 1 : $tahun] : null;
        $berikutnya = $this->masaDepan($bulan === 12 ? 1 : $bulan + 1, $bulan === 12 ? $tahun + 1 : $tahun)
            ? null : [$bulan === 12 ? 1 : $bulan + 1, $bulan === 12 ? $tahun + 1 : $tahun];

        return view('simpanan.data', compact(
            'bulan', 'tahun', 'jenis', 'jenisTampil', 'totalJenis', 'daftar', 'daftarTahun',
            'riwayat', 'sebelumnya', 'berikutnya'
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
                'tgl'       => $acuan->format('Y-m-d'),
                'tanggal'   => $acuan->format('d/m/Y'),
                'tipe'      => $t->status === 'lunas' ? 'Setoran' : 'Belum dibayar',
                'jenis'     => $label[$t->jenis],
                'nominal'   => $t->nominal,
                'tanda'     => $t->status === 'lunas' ? '+' : '',
                'ket'       => trim(($bulanan ? 'Iuran ' . $namaBulan[$t->bulan] . ' ' . $t->tahun : '')
                    . ($bulanan && $t->keterangan ? ' · ' : '') . ($t->keterangan ?? '')),
                'oleh'      => $t->dicatat_oleh_nama,
                'atas_nama' => $t->nama_anggota,
            ]);
        }

        foreach (PenarikanSimpanan::where('user_id', $anggota->id)->get() as $p) {
            $riwayat->push([
                'urut'      => $p->tanggal->format('Y-m-d') . sprintf('%010d', $p->id),
                'tgl'       => $p->tanggal->format('Y-m-d'),
                'tanggal'   => $p->tanggal->format('d/m/Y'),
                'tipe'      => 'Penarikan',
                'jenis'     => $label[$p->jenis],
                'nominal'   => $p->nominal,
                'tanda'     => '-',
                'ket'       => $p->keterangan,
                'oleh'      => $p->dicatat_oleh_nama,
                'atas_nama' => $p->nama_anggota,
            ]);
        }

        $riwayat = $riwayat->sortByDesc('urut')->values();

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

    private function keteranganPotongan(int $bulan, int $tahun): string
    {
        return 'Potong gaji ' . config('koperasi.nama_bulan')[$bulan] . ' ' . $tahun;
    }

    // Cicilan yang sudah tercatat lewat potong gaji pada periode itu: [user_id => total rupiah]
    private function cicilanTercatat(int $bulan, int $tahun): array
    {
        return PembayaranPinjaman::where('sumber', 'potong_gaji')
            ->where('keterangan', $this->keteranganPotongan($bulan, $tahun))
            ->selectRaw('user_id, SUM(jumlah) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    // Nominal SHR terakhir tiap anggota sebelum periode ini: [user_id => nominal]
    private function shrBulanLalu(array $idAnggota, int $bulan, int $tahun): array
    {
        if (! $idAnggota) {
            return [];
        }

        return TransaksiSimpanan::where('jenis', 'shr')
            ->whereIn('user_id', $idAnggota)
            ->whereRaw('(tahun * 100 + bulan) < ?', [$tahun * 100 + $bulan])
            ->orderByDesc('tahun')->orderByDesc('bulan')->orderByDesc('id')
            ->get(['user_id', 'nominal'])
            ->unique('user_id')
            ->pluck('nominal', 'user_id')
            ->map(fn ($v) => (int) $v)
            ->all();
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