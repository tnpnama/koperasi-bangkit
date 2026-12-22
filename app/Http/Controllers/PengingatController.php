<?php

namespace App\Http\Controllers;

use App\Models\LogPengingatWa;
use App\Models\PeriodeShu;
use App\Models\TemplateWa;
use App\Support\Pengingat;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengingatController extends Controller
{
    private function jenisDipilih(Request $request): string
    {
        $jenis = (string) $request->input('jenis');

        return array_key_exists($jenis, Pengingat::JENIS) ? $jenis : 'pengingat';
    }

    // Periode SHU untuk Slip SHU: yang dipilih, atau periode tertutup terakhir
    private function periodeShu(Request $request): ?PeriodeShu
    {
        $id = (int) $request->input('periode');

        return ($id ? PeriodeShu::where('status', 'ditutup')->find($id) : null)
            ?? PeriodeShu::where('status', 'ditutup')->orderByDesc('selesai')->first();
    }

    // Data yang dipakai untuk mengisi tanda di template
    private function umum(Carbon $hari, ?PeriodeShu $periode): array
    {
        $namaBulan = config('koperasi.nama_bulan');

        return [
            'koperasi' => config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa'),
            'bulan'    => $namaBulan[$hari->month] . ' ' . $hari->year,
            'tahun'    => $periode?->selesai?->year ?? $hari->year,
            'tanggal'  => $hari->day . ' ' . $namaBulan[$hari->month] . ' ' . $hari->year,
        ];
    }

    // ===== Halaman utama: tab Kirim | Template | Riwayat =====
    public function index(Request $request)
    {
        $hari = today();
        $jenis = $this->jenisDipilih($request);
        $periode = $this->periodeShu($request);
        $umum = $this->umum($hari, $periode);

        $templates = TemplateWa::where('jenis', $jenis)->orderBy('id')->get();
        $dipakai = $templates->firstWhere('id', (int) $request->input('template')) ?? $templates->first();

        $daftar = Pengingat::daftarUntuk($jenis, $hari, $periode?->id);

        // Kapan terakhir dikirim (jenis ini), dan apakah sudah dikirim bulan ini
        $terakhir = LogPengingatWa::where('jenis', $jenis)
            ->selectRaw('user_id, MAX(created_at) as terakhir')
            ->groupBy('user_id')->pluck('terakhir', 'user_id')
            ->map(fn ($t) => Carbon::parse($t))->all();

        foreach ($daftar as &$d) {
            $d['pesan'] = $dipakai ? Pengingat::isiPesan($jenis, $dipakai->isi, $d, $umum) : '';
            $t = $terakhir[$d['user_id']] ?? null;
            $d['terakhir'] = $t?->format('d/m/Y H:i');
            $d['bulan_ini'] = $t && $t->isSameMonth($hari);
        }
        unset($d);

        $ringkas = [
            'jumlah'      => count($daftar),
            'belum'       => count(array_filter($daftar, fn ($d) => ! $d['bulan_ini'] && $d['nomor_wa'])),
            'terlambat'   => count(array_filter($daftar, fn ($d) => ! empty($d['terlambat']))),
            'tidak_valid' => count(array_filter($daftar, fn ($d) => ! $d['nomor_wa'])),
        ];

        $riwayat = LogPengingatWa::orderByDesc('id')->limit(100)->get();

        return view('pengingat.index', [
            'jenis' => $jenis, 'periode' => $periode,
            'daftarPeriode' => PeriodeShu::where('status', 'ditutup')->orderByDesc('selesai')->get(),
            'bulanTeks' => $umum['bulan'], 'templates' => $templates, 'dipakai' => $dipakai,
            'daftar' => $daftar, 'ringkas' => $ringkas, 'riwayat' => $riwayat,
            'bawaan' => Pengingat::BAWAAN,
        ]);
    }

    // ===== Kirim: catat lalu arahkan ke WhatsApp =====
    // Dari tombol di daftar (fetch, mengembalikan tautan) atau form biasa (langsung diarahkan)
    public function kirim(Request $request)
    {
        $data = $request->validate([
            'user_id'     => ['required', 'integer'],
            'template_id' => ['required', 'integer'],
            'jenis'       => ['required', Rule::in(array_keys(Pengingat::JENIS))],
            'periode'     => ['nullable', 'integer'],
        ]);
        $jenis = $data['jenis'];
        $json = $request->expectsJson();

        $gagal = function (string $pesan) use ($json, $jenis) {
            return $json
                ? response()->json(['ok' => false, 'pesan' => $pesan], 422)
                : redirect()->route('admin.pengingat.index', ['jenis' => $jenis])->with('error', $pesan);
        };

        $template = TemplateWa::where('jenis', $jenis)->find($data['template_id']);
        if (! $template) {
            return $gagal('Template yang dipilih sudah tidak ada. Pilih template lain.');
        }

        $hari = today();
        $periode = $this->periodeShu($request);
        $item = collect(Pengingat::daftarUntuk($jenis, $hari, $periode?->id))->firstWhere('user_id', (int) $data['user_id']);

        if (! $item) {
            return $gagal('Anggota itu sudah tidak ada di daftar ini.');
        }
        if (! $item['nomor_wa']) {
            return $gagal("No. HP {$item['nama']} tidak valid, jadi pesan tidak bisa dikirim. Perbaiki di Kelola Data Anggota.");
        }

        $pesan = Pengingat::isiPesan($jenis, $template->isi, $item, $this->umum($hari, $periode));

        $pelaku = auth()->user();
        LogPengingatWa::create([
            'user_id'           => $item['user_id'],
            'jenis'             => $jenis,
            'nama_anggota'      => $item['nama'],
            'no_hp'             => $item['nomor_wa'],
            'template_nama'     => $template->nama,
            'pesan'             => $pesan,
            'dikirim_oleh_id'   => $pelaku->id,
            'dikirim_oleh_nama' => $pelaku->nama_lengkap,
        ]);

        $url = Pengingat::tautan($item['nomor_wa'], $pesan);

        return $json ? response()->json(['ok' => true, 'url' => $url]) : redirect()->away($url);
    }

    // Template sistem dikembalikan ke isi bawaannya
    public function templateBawaan(TemplateWa $template)
    {
        $asli = Pengingat::BAWAAN[$template->jenis][$template->nama] ?? null;
        if ($asli === null) {
            return back()->with('error', 'Template ini bukan template bawaan sistem, jadi tidak ada isi asli untuk dikembalikan.');
        }

        $template->update(['isi' => $asli, 'diubah_oleh_nama' => auth()->user()->nama_lengkap]);

        return redirect()->route('admin.pengingat.index', ['jenis' => $template->jenis, 'template' => $template->id, 'tab' => 'template'])
            ->with('sukses', "Template \"{$template->nama}\" dikembalikan ke isi bawaan.");
    }

    // ===== Template =====
    public function templateBaru(Request $request)
    {
        return view('pengingat.template', ['template' => null, 'jenisAwal' => $this->jenisDipilih($request)]);
    }

    public function templateSimpan(Request $request)
    {
        $data = $this->periksaTemplate($request, true);

        $baru = TemplateWa::create($data + ['dibuat_oleh_nama' => auth()->user()->nama_lengkap]);

        return redirect()->route('admin.pengingat.index', ['jenis' => $baru->jenis, 'template' => $baru->id, 'tab' => 'template'])
            ->with('sukses', "Template \"{$baru->nama}\" tersimpan dan sedang dipakai.");
    }

    public function templateEdit(TemplateWa $template)
    {
        return view('pengingat.template', ['template' => $template, 'jenisAwal' => $template->jenis]);
    }

    public function templateUbah(Request $request, TemplateWa $template)
    {
        $data = $this->periksaTemplate($request, false);

        $template->update($data + ['diubah_oleh_nama' => auth()->user()->nama_lengkap]);

        return redirect()->route('admin.pengingat.index', ['jenis' => $template->jenis, 'template' => $template->id, 'tab' => 'template'])
            ->with('sukses', "Template \"{$template->nama}\" diperbarui.");
    }

    public function templateHapus(TemplateWa $template)
    {
        if (TemplateWa::where('jenis', $template->jenis)->count() <= 1) {
            return back()->with('error', 'Template terakhir untuk jenis pesan ini tidak bisa dihapus. Buat template baru dulu kalau ingin menggantinya.');
        }

        $nama = $template->nama;
        $jenis = $template->jenis;
        $template->delete();

        return redirect()->route('admin.pengingat.index', ['jenis' => $jenis, 'tab' => 'template'])->with('sukses', "Template \"{$nama}\" dihapus.");
    }

    private function periksaTemplate(Request $request, bool $denganJenis): array
    {
        $aturan = [
            'nama' => ['required', 'string', 'max:60'],
            'isi'  => ['required', 'string', 'max:1000'],
        ];
        if ($denganJenis) {
            $aturan['jenis'] = ['required', Rule::in(array_keys(Pengingat::JENIS))];
        }

        $data = $request->validate($aturan, [
            'nama.required'  => 'Nama template wajib diisi.',
            'nama.max'       => 'Nama template maksimal 60 huruf.',
            'isi.required'   => 'Isi pesan wajib diisi.',
            'isi.max'        => 'Isi pesan maksimal 1000 huruf.',
            'jenis.required' => 'Jenis pesan wajib dipilih.',
            'jenis.in'       => 'Jenis pesan tidak dikenal.',
        ]);

        $data['nama'] = trim($data['nama']);
        $data['isi'] = trim(str_replace(["\r\n", "\r"], "\n", $data['isi']));

        return $data;
    }
}