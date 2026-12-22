<?php

namespace App\Http\Controllers;

use App\Models\PenarikanSimpanan;
use App\Models\PeriodeShu;
use App\Models\ShuTahunan;
use App\Support\Shu;
use App\Support\Simpanan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * SHU per periode (dari RAT sebelumnya sampai RAT berikutnya).
 * Alur: Sementara (periode berjalan) -> Dikunci (Tutup Buku, SuperAdmin) -> Dibagikan (per anggota atau sekaligus).
 * Saat dibagikan, SHU dan pengembalian SHR dicatat sebagai uang keluar, jadi Kas di Neraca ikut berkurang.
 */
class ShuController extends Controller
{
    // ===== Halaman Hitung SHU =====
    public function index(Request $request)
    {
        $berjalan = PeriodeShu::berjalan();
        $semuaPeriode = PeriodeShu::orderByDesc('mulai')->orderByDesc('id')->get();
        $periode = $semuaPeriode->firstWhere('id', $request->integer('periode')) ?? $berjalan;
        $terkunci = $periode->ditutup();

        if ($terkunci) {
            $hasil = ShuTahunan::where('periode_id', $periode->id)->orderBy('nama_anggota')->get();
            $status = \App\Models\User::whereIn('id', $hasil->pluck('user_id'))->pluck('status', 'id');
            $baris = $hasil->map(fn ($r) => [
                'id' => $r->id, 'user_id' => $r->user_id, 'nama' => $r->nama_anggota, 'status' => $status[$r->user_id] ?? 'aktif',
                'wajib' => (int) $r->total_sim_wajib, 'jasa' => (int) $r->total_jasa_pinjaman, 'shr' => (int) $r->total_shr,
                'shu' => (int) $r->shu_diterima, 'dibagikan' => $r->status_bagi === 'dibagikan',
                'tanggal_bagi' => $r->tanggal_bagi, 'shr_kembali' => (int) $r->shr_dikembalikan,
            ])->all();
            $persen = ['wajib' => (float) $periode->persen_wajib, 'jasa' => (float) $periode->persen_jasa, 'shr' => (float) $periode->persen_shr];
        } else {
            $persen = Shu::persenSekarang();
            $baris = array_map(fn ($b) => $b + ['id' => null, 'dibagikan' => false, 'tanggal_bagi' => null, 'shr_kembali' => 0],
                Shu::hitungPeriode($periode->mulai, null, $persen));
        }

        $total = Shu::total($baris);
        $sudahBagi = array_sum(array_map(fn ($b) => $b['dibagikan'] ? $b['shu'] : 0, $baris));
        $jumlahSudah = count(array_filter($baris, fn ($b) => $b['dibagikan']));

        // Peringatan: SHU yang dibagikan lebih besar dari jasa yang terkumpul
        $peringatanJasa = $total['shu'] > $total['jasa'];

        $terbaruTertutup = PeriodeShu::where('status', 'ditutup')->orderByDesc('id')->value('id');
        $bisaBuka = $terkunci && $periode->id === $terbaruTertutup && $jumlahSudah === 0;

        return view('shu.index', compact(
            'periode', 'berjalan', 'semuaPeriode', 'terkunci', 'baris', 'total', 'persen',
            'sudahBagi', 'jumlahSudah', 'peringatanJasa', 'bisaBuka'
        ));
    }

    // ===== Tutup Buku (khusus SuperAdmin): kunci hasil periode berjalan =====
    public function tutup(Request $request)
    {
        $periode = PeriodeShu::berjalan();

        $data = $request->validate([
            'tanggal_rat' => ['required', 'date', 'before_or_equal:today'],
            'bulan_rat'   => ['required', 'in:lama,baru'],
        ], [
            'tanggal_rat.required'        => 'Tanggal RAT wajib diisi.',
            'tanggal_rat.before_or_equal' => 'Tanggal RAT tidak boleh di masa depan. Tutup buku setelah RAT dilaksanakan.',
            'bulan_rat.required'          => 'Pilih bulan RAT masuk periode lama atau baru.',
        ]);

        $rat = Carbon::parse($data['tanggal_rat']);
        $selesai = $data['bulan_rat'] === 'lama' ? $rat->copy()->endOfMonth() : $rat->copy()->startOfMonth()->subDay();

        if ($selesai->lt($periode->mulai)) {
            return back()->withInput()->with('error', 'Periode tidak valid: tanggal akhir periode (' . $selesai->format('d/m/Y') . ') lebih awal dari awal periode (' . $periode->mulai->format('d/m/Y') . ').');
        }

        $pelaku = auth()->user();
        $namaBulan = config('koperasi.nama_bulan');

        $hasil = DB::transaction(function () use ($periode, $selesai, $rat, $pelaku, $namaBulan) {
            $p = PeriodeShu::whereKey($periode->id)->lockForUpdate()->first();
            if ($p->ditutup()) {
                return 'sudah';
            }

            $persen = Shu::persenSekarang();
            $baris = Shu::hitungPeriode($p->mulai, $selesai, $persen);
            if (! $baris) {
                return 'kosong';
            }

            $sekarang = now();
            ShuTahunan::insert(array_map(fn ($b) => [
                'periode_id' => $p->id, 'user_id' => $b['user_id'], 'nama_anggota' => $b['nama'], 'tahun' => $selesai->year,
                'total_sim_wajib' => $b['wajib'], 'total_jasa_pinjaman' => $b['jasa'], 'total_shr' => $b['shr'], 'shu_diterima' => $b['shu'],
                'dihitung_oleh' => $pelaku->nama_lengkap, 'created_at' => $sekarang, 'updated_at' => $sekarang,
            ], $baris));

            $p->update([
                'nama' => 'SHU ' . $namaBulan[$p->mulai->month] . ' ' . $p->mulai->year . ' - ' . $namaBulan[$selesai->month] . ' ' . $selesai->year,
                'selesai' => $selesai->toDateString(), 'tanggal_rat' => $rat->toDateString(), 'status' => 'ditutup',
                'persen_wajib' => $persen['wajib'], 'persen_jasa' => $persen['jasa'], 'persen_shr' => $persen['shr'],
                'ditutup_pada' => $sekarang, 'ditutup_oleh_nama' => $pelaku->nama_lengkap,
            ]);

            // Periode berikutnya langsung berjalan
            $mulaiBaru = $selesai->copy()->addDay()->startOfMonth();
            PeriodeShu::create(['nama' => 'Periode ' . $mulaiBaru->year, 'mulai' => $mulaiBaru->toDateString(), 'status' => 'berjalan']);

            return $p->id;
        });

        if ($hasil === 'sudah') {
            return redirect()->route('admin.shu.index')->with('error', 'Periode ini sudah ditutup.');
        }
        if ($hasil === 'kosong') {
            return redirect()->route('admin.shu.index')->with('error', 'Belum ada simpanan wajib, SHR, atau pembayaran pinjaman pada periode ini, jadi belum bisa ditutup.');
        }

        return redirect()->route('admin.shu.index', ['periode' => $hasil])
            ->with('sukses', 'Periode ditutup dan hasil SHU terkunci. Periode baru dimulai ' . $selesai->copy()->addDay()->startOfMonth()->format('d/m/Y') . '. Lanjutkan dengan membagikan SHU.');
    }

    // ===== Bagikan SHU: satu anggota =====
    public function bagikan(Request $request, ShuTahunan $hasil)
    {
        $tanggal = $this->tanggalBagi($request);
        $saldo = Simpanan::saldoSemua();

        $ok = DB::transaction(fn () => $this->catatBagi($hasil->id, $tanggal, $saldo));

        return redirect()->route('admin.shu.index', ['periode' => $hasil->periode_id])
            ->with($ok ? 'sukses' : 'error', $ok ? "SHU {$hasil->nama_anggota} dicatat sudah dibagikan." : 'SHU anggota ini sudah dibagikan sebelumnya.');
    }

    // ===== Bagikan SHU: semua yang belum =====
    public function bagikanSemua(Request $request, PeriodeShu $periode)
    {
        abort_unless($periode->ditutup(), 404);
        $tanggal = $this->tanggalBagi($request);
        $saldo = Simpanan::saldoSemua();

        $jumlah = DB::transaction(function () use ($periode, $tanggal, &$saldo) {
            $n = 0;
            foreach (ShuTahunan::where('periode_id', $periode->id)->where('status_bagi', 'belum')->pluck('id') as $id) {
                $n += $this->catatBagi($id, $tanggal, $saldo) ? 1 : 0;
            }

            return $n;
        });

        return redirect()->route('admin.shu.index', ['periode' => $periode->id])
            ->with($jumlah ? 'sukses' : 'error', $jumlah ? "SHU {$jumlah} anggota dicatat sudah dibagikan." : 'Tidak ada SHU yang belum dibagikan.');
    }

    // ===== Buka kunci (khusus SuperAdmin): hanya periode tertutup terbaru yang belum ada pembagiannya =====
    public function buka(PeriodeShu $periode)
    {
        $terbaru = PeriodeShu::where('status', 'ditutup')->orderByDesc('id')->value('id');

        if (! $periode->ditutup() || $periode->id !== $terbaru) {
            return back()->with('error', 'Hanya periode tertutup yang paling baru yang bisa dibuka kuncinya.');
        }
        if (ShuTahunan::where('periode_id', $periode->id)->where('status_bagi', 'dibagikan')->exists()) {
            return back()->with('error', 'Tidak bisa dibuka karena sudah ada SHU yang dibagikan.');
        }

        DB::transaction(function () use ($periode) {
            ShuTahunan::where('periode_id', $periode->id)->delete();
            // Periode berjalan yang dibuat otomatis saat tutup buku dibuang, periode ini kembali berjalan
            PeriodeShu::where('status', 'berjalan')->where('id', '>', $periode->id)->delete();
            $periode->update([
                'status' => 'berjalan', 'selesai' => null, 'tanggal_rat' => null, 'persen_wajib' => null, 'persen_jasa' => null,
                'persen_shr' => null, 'ditutup_pada' => null, 'ditutup_oleh_nama' => null, 'nama' => 'Periode ' . $periode->mulai->year,
            ]);
        });

        return redirect()->route('admin.shu.index')->with('sukses', 'Kunci dibuka. Hasil dihitung ulang dari data terbaru dan perlu ditutup lagi.');
    }

    // ----- bantuan -----

    private function tanggalBagi(Request $request): string
    {
        return $request->validate(['tanggal' => ['required', 'date', 'before_or_equal:today']], [
            'tanggal.required'        => 'Tanggal pembagian wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal pembagian tidak boleh di masa depan.',
        ])['tanggal'];
    }

    // Menandai satu hasil sudah dibagikan dan mengembalikan SHR anggota itu (sebagai penarikan SHR).
    // $saldo: saldo semua anggota, dikurangi sendiri supaya beberapa baris berturut-turut tetap benar.
    private function catatBagi(int $id, string $tanggal, array &$saldo): bool
    {
        $r = ShuTahunan::whereKey($id)->lockForUpdate()->first();
        if (! $r || $r->status_bagi === 'dibagikan') {
            return false;
        }

        $pelaku = auth()->user();
        $dapat = max((int) ($saldo[$r->user_id]['shr'] ?? 0), 0);
        $kembali = min((int) $r->total_shr, $dapat);

        if ($kembali > 0) {
            PenarikanSimpanan::create([
                'user_id' => $r->user_id, 'nama_anggota' => $r->nama_anggota, 'jenis' => 'shr', 'nominal' => $kembali,
                'tanggal' => $tanggal, 'keterangan' => 'Pengembalian SHR bersama pembagian SHU',
                'dicatat_oleh_id' => $pelaku->id, 'dicatat_oleh_nama' => $pelaku->nama_lengkap,
            ]);
            $saldo[$r->user_id]['shr'] = $dapat - $kembali;
        }

        $r->update([
            'status_bagi' => 'dibagikan', 'tanggal_bagi' => $tanggal, 'shr_dikembalikan' => $kembali,
            'dibagikan_oleh_nama' => $pelaku->nama_lengkap,
        ]);

        return true;
    }
}
