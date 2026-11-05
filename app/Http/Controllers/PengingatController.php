<?php

namespace App\Http\Controllers;

use App\Models\LogPengingatWa;
use App\Models\ShuTahunan;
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

    // Tahun untuk Slip SHU: tahun yang dipilih, atau tahun terakhir yang hasil SHU-nya sudah disimpan
    private function tahunShu(Request $request): int
    {
        $tahun = (int) $request->input('tahun', ShuTahunan::max('tahun') ?: now()->year);

        return ($tahun < 2020 || $tahun > now()->year) ? now()->year : $tahun;
    }

    // Data yang dipakai untuk mengisi tanda di template
    private function umum(Carbon $hari, int $tahun): array
    {
        $namaBulan = config('koperasi.nama_bulan');

        return [
            'koperasi' => config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa'),
            'bulan'    => $namaBulan[$hari->month] . ' ' . $hari->year,
            'tahun'    => $tahun,
            'tanggal'  => $hari->day . ' ' . $namaBulan[$hari->month] . ' ' . $hari->year,
        ];
    }

    // ===== Halaman utama: daftar anggota, template, dan riwayat =====
    public function index(Request $request)
    {
        $hari = today();
        $jenis = $this->jenisDipilih($request);
        $tahun = $this->tahunShu($request);
        $umum = $this->umum($hari, $tahun);

        $templates = TemplateWa::where('jenis', $jenis)->orderBy('id')->get();
        $dipakai = $templates->firstWhere('id', (int) $request->input('template')) ?? $templates->first();

        $semua = Pengingat::daftarUntuk($jenis, $hari, $tahun);

        // Kotak cari: nama atau nomor HP. Ringkasan di atas tetap menghitung semua anggota.
        $cari = trim((string) $request->input('cari'));
        $daftar = $cari === ''
            ? $semua
            : array_values(array_filter($semua, fn ($d) => mb_stripos($d['nama'] . ' ' . $d['no_hp'], $cari) !== false));

        foreach ($daftar as &$d) {
            $d['pesan'] = $dipakai ? Pengingat::isiPesan($jenis, $dipakai->isi, $d, $umum) : '';
        }
        unset($d);

        $terakhir = LogPengingatWa::where('jenis', $jenis)
            ->selectRaw('user_id, MAX(created_at) as terakhir')
            ->groupBy('user_id')->pluck('terakhir', 'user_id')
            ->map(fn ($t) => Carbon::parse($t))->all();

        $riwayat = LogPengingatWa::orderByDesc('id')->limit(15)->get();

        return view('pengingat.index', [
            'jenis' => $jenis, 'tahun' => $tahun, 'daftarTahun' => range(now()->year, 2020),
            'bulanTeks' => $umum['bulan'], 'templates' => $templates, 'dipakai' => $dipakai,
            'daftar' => $daftar, 'semua' => $semua, 'cari' => $cari, 'terakhir' => $terakhir, 'riwayat' => $riwayat,
            'shuTersimpan' => $jenis === 'shu' ? count($semua) > 0 : true,
        ]);
    }

    // ===== Kirim: catat lalu arahkan ke WhatsApp =====
    public function kirim(Request $request)
    {
        $data = $request->validate([
            'user_id'     => ['required', 'integer'],
            'template_id' => ['required', 'integer'],
            'jenis'       => ['required', Rule::in(array_keys(Pengingat::JENIS))],
            'tahun'       => ['nullable', 'integer'],
        ]);
        $jenis = $data['jenis'];

        $kembali = fn () => redirect()->route('admin.pengingat.index', ['jenis' => $jenis]);

        $template = TemplateWa::where('jenis', $jenis)->find($data['template_id']);
        if (! $template) {
            return $kembali()->with('error', 'Template yang dipilih sudah tidak ada. Pilih template lain.');
        }

        $hari = today();
        $tahun = $this->tahunShu($request);
        $item = collect(Pengingat::daftarUntuk($jenis, $hari, $tahun))->firstWhere('user_id', (int) $data['user_id']);

        if (! $item) {
            return $kembali()->with('error', 'Anggota itu sudah tidak ada di daftar ini.');
        }
        if (! $item['nomor_wa']) {
            return $kembali()->with('error', "No. HP {$item['nama']} tidak valid, jadi pesan tidak bisa dikirim. Perbaiki di Kelola Data Anggota.");
        }

        $pesan = Pengingat::isiPesan($jenis, $template->isi, $item, $this->umum($hari, $tahun));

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

        return redirect()->away(Pengingat::tautan($item['nomor_wa'], $pesan));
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

        return redirect()->route('admin.pengingat.index', ['jenis' => $baru->jenis, 'template' => $baru->id])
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

        return redirect()->route('admin.pengingat.index', ['jenis' => $template->jenis, 'template' => $template->id])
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

        return redirect()->route('admin.pengingat.index', ['jenis' => $jenis])->with('sukses', "Template \"{$nama}\" dihapus.");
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