<?php

namespace App\Http\Controllers;

use App\Models\LogPengingatWa;
use App\Models\TemplateWa;
use App\Support\Pengingat;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PengingatController extends Controller
{
    private function bulanTeks(Carbon $hari): string
    {
        return config('koperasi.nama_bulan')[$hari->month] . ' ' . $hari->year;
    }

    // ===== Halaman utama: daftar yang perlu diingatkan, template, dan riwayat =====
    public function index(Request $request)
    {
        $hari = today();
        $bulanTeks = $this->bulanTeks($hari);
        $koperasi = config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa');

        $templates = TemplateWa::orderBy('id')->get();
        $dipakai = $templates->firstWhere('id', (int) $request->input('template')) ?? $templates->first();

        $semua = Pengingat::daftar($hari);

        // Kotak cari: nama atau nomor HP. Ringkasan di atas tetap menghitung semua anggota.
        $cari = trim((string) $request->input('cari'));
        $daftar = $cari === ''
            ? $semua
            : array_values(array_filter($semua, fn ($d) => mb_stripos($d['nama'] . ' ' . $d['no_hp'], $cari) !== false));

        foreach ($daftar as &$d) {
            $d['pesan'] = $dipakai ? Pengingat::isiPesan($dipakai->isi, $d, $bulanTeks, $koperasi) : '';
        }
        unset($d);

        $terakhir = LogPengingatWa::selectRaw('user_id, MAX(created_at) as terakhir')
            ->groupBy('user_id')->pluck('terakhir', 'user_id')
            ->map(fn ($t) => Carbon::parse($t))->all();

        $riwayat = LogPengingatWa::orderByDesc('id')->limit(15)->get();

        $total = array_sum(array_column($semua, 'total'));
        $terlambat = count(array_filter($semua, fn ($d) => $d['terlambat']));

        return view('pengingat.index', [
            'bulanTeks' => $bulanTeks, 'templates' => $templates, 'dipakai' => $dipakai,
            'daftar' => $daftar, 'terakhir' => $terakhir, 'riwayat' => $riwayat,
            'total' => $total, 'terlambat' => $terlambat,
            'cari' => $cari, 'jumlahSemua' => count($semua),
        ]);
    }

    // ===== Kirim: catat lalu arahkan ke WhatsApp =====
    public function kirim(Request $request)
    {
        $data = $request->validate([
            'user_id'     => ['required', 'integer'],
            'template_id' => ['required', 'integer'],
        ]);

        $template = TemplateWa::find($data['template_id']);
        if (! $template) {
            return redirect()->route('admin.pengingat.index')->with('error', 'Template yang dipilih sudah tidak ada. Pilih template lain.');
        }

        $hari = today();
        $item = collect(Pengingat::daftar($hari))->firstWhere('user_id', (int) $data['user_id']);

        if (! $item) {
            return redirect()->route('admin.pengingat.index')
                ->with('error', 'Anggota itu sudah tidak punya tagihan yang perlu diingatkan.');
        }
        if (! $item['nomor_wa']) {
            return redirect()->route('admin.pengingat.index')
                ->with('error', "No. HP {$item['nama']} tidak valid, jadi pesan tidak bisa dikirim. Perbaiki di Kelola Data Anggota.");
        }

        $pesan = Pengingat::isiPesan(
            $template->isi, $item, $this->bulanTeks($hari),
            config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa')
        );

        $pelaku = auth()->user();
        LogPengingatWa::create([
            'user_id'             => $item['user_id'],
            'nama_anggota'        => $item['nama'],
            'no_hp'               => $item['nomor_wa'],
            'template_nama'       => $template->nama,
            'pesan'               => $pesan,
            'dikirim_oleh_id'     => $pelaku->id,
            'dikirim_oleh_nama'   => $pelaku->nama_lengkap,
        ]);

        return redirect()->away(Pengingat::tautan($item['nomor_wa'], $pesan));
    }

    // ===== Template =====
    public function templateBaru()
    {
        return view('pengingat.template', ['template' => null]);
    }

    public function templateSimpan(Request $request)
    {
        $data = $this->periksaTemplate($request);

        $baru = TemplateWa::create($data + ['dibuat_oleh_nama' => auth()->user()->nama_lengkap]);

        return redirect()->route('admin.pengingat.index', ['template' => $baru->id])
            ->with('sukses', "Template \"{$baru->nama}\" tersimpan dan sedang dipakai.");
    }

    public function templateEdit(TemplateWa $template)
    {
        return view('pengingat.template', compact('template'));
    }

    public function templateUbah(Request $request, TemplateWa $template)
    {
        $data = $this->periksaTemplate($request);

        $template->update($data + ['diubah_oleh_nama' => auth()->user()->nama_lengkap]);

        return redirect()->route('admin.pengingat.index', ['template' => $template->id])
            ->with('sukses', "Template \"{$template->nama}\" diperbarui.");
    }

    public function templateHapus(TemplateWa $template)
    {
        if (TemplateWa::count() <= 1) {
            return back()->with('error', 'Template terakhir tidak bisa dihapus. Buat template baru dulu kalau ingin menggantinya.');
        }

        $nama = $template->nama;
        $template->delete();

        return redirect()->route('admin.pengingat.index')->with('sukses', "Template \"{$nama}\" dihapus.");
    }

    private function periksaTemplate(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
            'isi'  => ['required', 'string', 'max:1000'],
        ], [
            'nama.required' => 'Nama template wajib diisi.',
            'nama.max'      => 'Nama template maksimal 60 huruf.',
            'isi.required'  => 'Isi pesan wajib diisi.',
            'isi.max'       => 'Isi pesan maksimal 1000 huruf.',
        ]);

        $data['nama'] = trim($data['nama']);
        $data['isi'] = trim(str_replace(["\r\n", "\r"], "\n", $data['isi']));

        return $data;
    }
}