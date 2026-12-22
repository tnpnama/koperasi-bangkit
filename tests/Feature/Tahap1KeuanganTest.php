<?php

namespace Tests\Feature;

use App\Models\KategoriDana;
use App\Models\PenarikanSimpanan;
use App\Models\PeriodeShu;
use App\Models\ShuTahunan;
use App\Models\TransaksiDana;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\Neraca;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap1KeuanganTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-22 09:00:00');
        $this->super = $this->buatUser('Super', 'superadmin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatUser(string $nama, string $role = 'anggota'): User
    {
        return User::forceCreate([
            'nama_lengkap' => $nama, 'username' => strtolower($nama) . random_int(100, 999), 'password' => bcrypt('rahasia123'),
            'no_hp' => '08123456789', 'jabatan' => 'Guru', 'role' => $role, 'is_admin' => false, 'status' => 'aktif',
        ]);
    }

    private function setor(User $u, string $jenis, int $nominal, int $bulan, int $tahun = 2026): void
    {
        TransaksiSimpanan::create([
            'user_id' => $u->id, 'nama_anggota' => $u->nama_lengkap, 'jenis' => $jenis, 'nominal' => $nominal,
            'bulan' => $bulan, 'tahun' => $tahun, 'status' => 'lunas', 'dicatat_oleh_nama' => 'Test',
        ]);
    }

    public function test_kategori_awal_ada_dan_halaman_tampil(): void
    {
        $this->assertSame(8, KategoriDana::count());

        foreach (['admin.neraca.index', 'admin.neraca.dana-lain', 'admin.neraca.riwayat', 'admin.shu.index', 'admin.konfigurasi.index'] as $rute) {
            $this->actingAs($this->super)->get(route($rute))->assertOk();
        }
    }

    public function test_biaya_mengurangi_kas_dan_neraca_tetap_konsisten(): void
    {
        $a = $this->buatUser('Anggota A');
        $this->setor($a, 'pokok', 50000, 12);
        $this->setor($a, 'wajib', 25000, 12);
        $this->assertSame(75000, Neraca::hitung(12, 2026)['kas']);

        $k = KategoriDana::where('arah', 'keluar')->first();
        $this->actingAs($this->super)->post(route('admin.neraca.dana-lain.simpan'), [
            'tanggal' => '2026-12-10', 'arah' => 'keluar', 'kategori_id' => $k->id, 'jumlah' => '20.000', 'keterangan' => 'Fotokopi',
        ])->assertSessionHasNoErrors();

        $n = Neraca::hitung(12, 2026);
        $this->assertSame(55000, $n['kas']);
        $this->assertSame($n['totalAktiva'], $n['totalPasiva']);

        $m = KategoriDana::where('arah', 'masuk')->first();
        $this->actingAs($this->super)->post(route('admin.neraca.dana-lain.simpan'), [
            'tanggal' => '2026-12-11', 'arah' => 'masuk', 'kategori_id' => $m->id, 'jumlah' => '5000', 'keterangan' => 'Bunga',
        ]);
        $n = Neraca::hitung(12, 2026);
        $this->assertSame(60000, $n['kas']);
        $this->assertSame($n['totalAktiva'], $n['totalPasiva']);
    }

    public function test_kategori_harus_sesuai_arah_dan_pembatalan_butuh_alasan(): void
    {
        $masuk = KategoriDana::where('arah', 'masuk')->first();
        $this->actingAs($this->super)->post(route('admin.neraca.dana-lain.simpan'), [
            'tanggal' => '2026-12-10', 'arah' => 'keluar', 'kategori_id' => $masuk->id, 'jumlah' => '1000', 'keterangan' => 'x',
        ])->assertSessionHasErrors('kategori_id');
        $this->assertSame(0, TransaksiDana::count());

        $keluar = KategoriDana::where('arah', 'keluar')->first();
        $this->actingAs($this->super)->post(route('admin.neraca.dana-lain.simpan'), [
            'tanggal' => '2026-12-10', 'arah' => 'keluar', 'kategori_id' => $keluar->id, 'jumlah' => '1000', 'keterangan' => 'ATK',
        ]);
        $d = TransaksiDana::first();

        $this->actingAs($this->super)->post(route('admin.neraca.dana-lain.batal', $d), ['alasan' => ''])->assertSessionHasErrors('alasan');
        $this->assertNull($d->fresh()->dibatalkan_pada);

        $this->actingAs($this->super)->post(route('admin.neraca.dana-lain.batal', $d), ['alasan' => 'Salah input']);
        $this->assertNotNull($d->fresh()->dibatalkan_pada);
        $this->assertSame(0, Keuangan::danaLainSampai('2026-12-31', 'keluar'));
    }

    public function test_cocokkan_kas_menghitung_selisih_dan_minta_keterangan(): void
    {
        $a = $this->buatUser('Anggota A');
        $this->setor($a, 'pokok', 50000, 12);

        $this->actingAs($this->super)->post(route('admin.neraca.cocok-kas.simpan'), [
            'tanggal' => '2026-12-22', 'tunai' => '30.000', 'bank' => '10.000', 'keterangan' => '',
        ])->assertSessionHasErrors('keterangan');

        $this->actingAs($this->super)->post(route('admin.neraca.cocok-kas.simpan'), [
            'tanggal' => '2026-12-22', 'tunai' => '30.000', 'bank' => '10.000', 'keterangan' => 'Belum dicatat',
        ])->assertSessionHasNoErrors();
        $c = \App\Models\CocokKas::first();
        $this->assertSame(50000, (int) $c->kas_sistem);
        $this->assertSame(-10000, (int) $c->selisih);

        $this->actingAs($this->super)->post(route('admin.neraca.cocok-kas.simpan'), [
            'tanggal' => '2026-12-22', 'tunai' => '50.000', 'bank' => '0',
        ]);
        $this->assertSame(0, (int) \App\Models\CocokKas::orderByDesc('id')->first()->selisih);
    }

    public function test_alur_shu_sementara_kunci_dan_bagikan(): void
    {
        $a = $this->buatUser('Anggota A');
        $b = $this->buatUser('Anggota B');
        foreach ([1, 2, 3] as $bln) {
            $this->setor($a, 'wajib', 25000, $bln);
            $this->setor($a, 'shr', 10000, $bln);
        }
        $this->setor($b, 'wajib', 25000, 3);

        // Periode berjalan dimulai dari setoran paling awal
        $p = PeriodeShu::berjalan();
        $this->assertSame('2026-01-01', $p->mulai->toDateString());

        // Admin biasa tidak boleh menutup buku
        $admin = $this->buatUser('Admin');
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->post(route('admin.shu.tutup'), ['tanggal_rat' => '2026-12-20', 'bulan_rat' => 'lama'])->assertForbidden();

        // SuperAdmin menutup
        $this->actingAs($this->super)->post(route('admin.shu.tutup'), ['tanggal_rat' => '2026-12-20', 'bulan_rat' => 'lama'])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertTrue($p->ditutup());
        $this->assertSame('2026-12-31', $p->selesai->toDateString());
        $this->assertSame(2, ShuTahunan::where('periode_id', $p->id)->count());
        $this->assertSame('2027-01-01', PeriodeShu::where('status', 'berjalan')->first()->mulai->toDateString());

        // A: wajib 75.000*35% + shr 30.000*20% = 26.250 + 6.000 = 32.250
        $hasilA = ShuTahunan::where('periode_id', $p->id)->where('user_id', $a->id)->first();
        $this->assertSame(32250, (int) $hasilA->shu_diterima);

        // Bagikan A: SHR 30.000 dikembalikan, SHU dicatat keluar
        $kasSebelum = Keuangan::kasSampai('2026-12-22');
        $this->actingAs($this->super)->post(route('admin.shu.bagikan', $hasilA), ['tanggal' => '2026-12-22'])->assertSessionHas('sukses');
        $this->assertSame('dibagikan', $hasilA->fresh()->status_bagi);
        $this->assertSame(30000, (int) $hasilA->fresh()->shr_dikembalikan);
        $this->assertSame(1, PenarikanSimpanan::where('user_id', $a->id)->where('jenis', 'shr')->count());
        $this->assertSame($kasSebelum - 30000 - 32250, Keuangan::kasSampai('2026-12-22'));

        $n = Neraca::hitung(12, 2026);
        $this->assertSame($n['totalAktiva'], $n['totalPasiva']);

        // Dibagikan dua kali ditolak
        $this->actingAs($this->super)->post(route('admin.shu.bagikan', $hasilA), ['tanggal' => '2026-12-22'])->assertSessionHas('error');
        $this->assertSame(1, PenarikanSimpanan::where('user_id', $a->id)->where('jenis', 'shr')->count());

        // Kunci tidak bisa dibuka setelah ada pembagian
        $this->actingAs($this->super)->delete(route('admin.shu.buka', $p))->assertSessionHas('error');
        $this->assertTrue($p->fresh()->ditutup());

        // Bagikan semua sisanya
        $this->actingAs($this->super)->post(route('admin.shu.bagikan-semua', $p), ['tanggal' => '2026-12-22'])->assertSessionHas('sukses');
        $this->assertSame(0, ShuTahunan::where('periode_id', $p->id)->where('status_bagi', 'belum')->count());
    }

    public function test_bulan_rat_masuk_periode_baru_dan_buka_kunci(): void
    {
        $a = $this->buatUser('Anggota A');
        $this->setor($a, 'wajib', 25000, 1);
        $this->setor($a, 'wajib', 25000, 12);

        $this->actingAs($this->super)->post(route('admin.shu.tutup'), ['tanggal_rat' => '2026-12-20', 'bulan_rat' => 'baru'])->assertSessionHasNoErrors();
        $p = PeriodeShu::where('status', 'ditutup')->first();
        $this->assertSame('2026-11-30', $p->selesai->toDateString());
        $this->assertSame(8750, (int) ShuTahunan::where('periode_id', $p->id)->first()->shu_diterima);   // hanya Januari: 25.000 x 35%
        $this->assertSame('2026-12-01', PeriodeShu::where('status', 'berjalan')->first()->mulai->toDateString());

        $this->actingAs($this->super)->delete(route('admin.shu.buka', $p))->assertSessionHas('sukses');
        $this->assertSame(0, ShuTahunan::count());
        $this->assertSame(1, PeriodeShu::count());
        $this->assertSame('berjalan', PeriodeShu::first()->status);
    }

    public function test_persen_shu_dari_konfigurasi_dan_dikunci_saat_ditutup(): void
    {
        $a = $this->buatUser('Anggota A');
        $this->setor($a, 'wajib', 100000, 6);

        $semua = [];
        foreach (\App\Support\Konfigurasi::DAFTAR as $k => $d) {
            $semua[$k] = \App\Support\Konfigurasi::tampil($d['tipe'], \App\Support\Konfigurasi::nilai($k));
        }
        $semua['shu_wajib'] = '50';

        $this->actingAs($this->super)->put(route('admin.konfigurasi.update'), $semua)->assertSessionHasNoErrors();
        $this->assertSame(1, \App\Models\LogKonfigurasi::count());

        $this->actingAs($this->super)->post(route('admin.shu.tutup'), ['tanggal_rat' => '2026-12-20', 'bulan_rat' => 'lama']);
        $p = PeriodeShu::where('status', 'ditutup')->first();
        $this->assertEquals(50, $p->persen_wajib);
        $this->assertSame(50000, (int) ShuTahunan::first()->shu_diterima);

        // Persen diubah lagi: hasil yang sudah dikunci tidak berubah
        $semua['shu_wajib'] = '10';
        $this->actingAs($this->super)->put(route('admin.konfigurasi.update'), $semua);
        $this->assertSame(50000, (int) ShuTahunan::first()->shu_diterima);
    }

    public function test_modal_awal_wajib_beralasan_setelah_ada_transaksi(): void
    {
        $semua = [];
        foreach (\App\Support\Konfigurasi::DAFTAR as $k => $d) {
            $semua[$k] = \App\Support\Konfigurasi::tampil($d['tipe'], \App\Support\Konfigurasi::nilai($k));
        }

        // Belum ada transaksi: boleh tanpa alasan
        $semua['modal_awal'] = '1.000.000';
        $this->actingAs($this->super)->put(route('admin.konfigurasi.update'), $semua)->assertSessionHasNoErrors();

        // Sudah ada transaksi: wajib alasan
        $this->setor($this->buatUser('Anggota A'), 'pokok', 50000, 12);
        $semua['modal_awal'] = '2.000.000';
        $this->actingAs($this->super)->put(route('admin.konfigurasi.update'), $semua)->assertSessionHasErrors('alasan');
        $this->assertSame('1000000', \Illuminate\Support\Facades\DB::table('konfigurasi')->where('kunci', 'modal_awal')->value('nilai'));

        $semua['alasan'] = 'Koreksi modal awal sesuai buku';
        $this->actingAs($this->super)->put(route('admin.konfigurasi.update'), $semua)->assertSessionHasNoErrors();
        $this->assertSame('Koreksi modal awal sesuai buku', \App\Models\LogKonfigurasi::where('label', 'like', 'Modal%')->orderByDesc('id')->value('alasan'));
    }

    public function test_kategori_bisa_ditambah_diubah_dan_dinonaktifkan(): void
    {
        $this->actingAs($this->super)->post(route('admin.konfigurasi.kategori.simpan'), ['nama' => 'Transport', 'arah' => 'keluar'])->assertSessionHas('sukses');
        $k = KategoriDana::where('nama', 'Transport')->first();
        $this->assertNotNull($k);

        $this->actingAs($this->super)->post(route('admin.konfigurasi.kategori.simpan'), ['nama' => 'Transport', 'arah' => 'keluar'])->assertSessionHas('error');
        $this->actingAs($this->super)->put(route('admin.konfigurasi.kategori.ubah', $k), ['nama' => 'Transportasi']);
        $this->assertSame('Transportasi', $k->fresh()->nama);

        $this->actingAs($this->super)->post(route('admin.konfigurasi.kategori.aktif', $k));
        $this->assertFalse((bool) $k->fresh()->aktif);
    }

    public function test_halaman_tampil_dengan_data_terisi(): void
    {
        $a = $this->buatUser('Anggota A');
        $this->setor($a, 'wajib', 25000, 3);
        $this->setor($a, 'shr', 10000, 3);
        $k = KategoriDana::where('arah', 'keluar')->first();
        TransaksiDana::create(['tanggal' => '2026-12-05', 'arah' => 'keluar', 'kategori_id' => $k->id, 'kategori_nama' => $k->nama, 'jumlah' => 5000, 'keterangan' => 'ATK', 'dicatat_oleh_nama' => 'T']);

        $this->actingAs($this->super)->post(route('admin.shu.tutup'), ['tanggal_rat' => '2026-12-20', 'bulan_rat' => 'lama']);
        $p = PeriodeShu::where('status', 'ditutup')->first();

        $this->actingAs($this->super)->get(route('admin.shu.index', ['periode' => $p->id]))->assertOk()->assertSee('Anggota A')->assertSee('Hasil resmi');
        $this->actingAs($this->super)->get(route('admin.neraca.index'))->assertOk()->assertSee('Total Aktiva');
        $this->actingAs($this->super)->get(route('admin.neraca.dana-lain'))->assertOk()->assertSee('ATK');
        $this->actingAs($this->super)->get(route('admin.neraca.riwayat'))->assertOk();
        $this->actingAs($this->super)->get(route('admin.konfigurasi.index'))->assertOk()->assertSee('Persentase SHU');
        $this->actingAs($this->super)->get(route('admin.laporan.neraca', ['bulan' => 12, 'tahun' => 2026]))->assertOk();
        $this->actingAs($this->super)->get(route('admin.laporan.shu', ['periode' => $p->id]))->assertOk();
    }
}
