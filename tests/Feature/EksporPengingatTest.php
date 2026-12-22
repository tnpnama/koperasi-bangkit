<?php

namespace Tests\Feature;

use App\Models\LogPengingatWa;
use App\Models\PinjamanCair;
use App\Models\RiwayatCetak;
use App\Models\TemplateWa;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use App\Support\Xlsx;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EksporPengingatTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $anggota;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-22 09:00:00');
        $this->super = $this->buat('Super', 'superadmin', '08123456789');
        $this->anggota = $this->buat('Budi', 'anggota', '08129998888');
        TransaksiSimpanan::create([
            'user_id' => $this->anggota->id, 'nama_anggota' => 'Budi', 'jenis' => 'wajib', 'nominal' => 50000,
            'bulan' => 11, 'tahun' => 2026, 'status' => 'lunas', 'dicatat_oleh_nama' => 'Test',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buat(string $nama, string $role, string $hp): User
    {
        return User::forceCreate([
            'nama_lengkap' => $nama, 'username' => strtolower($nama) . random_int(100, 999), 'password' => bcrypt('x12345678'),
            'no_hp' => $hp, 'jabatan' => 'Guru', 'role' => $role, 'is_admin' => false, 'status' => 'aktif',
        ]);
    }

    public function test_halaman_ekspor_dan_pratinjau_tampil(): void
    {
        $this->actingAs($this->super)->get(route('admin.laporan.index'))->assertOk()->assertSee('Riwayat Cetak');
        foreach (['neraca', 'buku-kas', 'simpanan', 'piutang', 'shu'] as $r) {
            $this->actingAs($this->super)->get(route('admin.laporan.' . $r))->assertOk()->assertSee('Pratinjau &amp; Sunting', false);
        }
    }

    public function test_peringatan_tidak_ikut_di_kertas(): void
    {
        $html = $this->actingAs($this->super)->get(route('admin.laporan.neraca'))->getContent();
        $kertas = substr($html, strpos($html, 'id="kertas"'), strpos($html, '<aside') - strpos($html, 'id="kertas"'));
        $this->assertStringNotContainsString('Cocokkan Kas', $kertas);
        $this->assertStringContainsString('Cocokkan Kas', $html);
    }

    public function test_xlsx_terunduh_dan_tercatat(): void
    {
        $r = $this->actingAs($this->super)->get(route('admin.laporan.simpanan', ['format' => 'xlsx']));
        $r->assertOk();
        $this->assertSame(1, RiwayatCetak::where('format', 'xlsx')->count());
        $isi = $r->streamedContent();
        $this->assertStringStartsWith('PK', $isi);

        $zip = new \ZipArchive();
        $f = tempnam(sys_get_temp_dir(), 't');
        file_put_contents($f, Xlsx::buat('Uji', [['a', ['v' => 5000, 'rp' => true]]]));
        $this->assertTrue($zip->open($f) === true);
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet1.xml'));
    }

    public function test_catat_cetak(): void
    {
        $this->actingAs($this->super)->postJson(route('admin.laporan.catat'), ['jenis' => 'neraca', 'judul' => 'Neraca', 'periode' => 'Des 2026'])->assertOk();
        $this->assertSame(1, RiwayatCetak::where('format', 'cetak')->count());
        $this->actingAs($this->super)->postJson(route('admin.laporan.catat'), ['jenis' => 'ngawur', 'judul' => 'x'])->assertStatus(422);
    }

    public function test_surat_tampil_dengan_peringatan_di_panel(): void
    {
        $aj = \App\Models\PengajuanPinjaman::forceCreate([
            'user_id' => $this->anggota->id, 'nama_anggota' => 'Budi', 'jenis' => 'bulanan', 'nominal' => 1000000, 'tenor' => 2,
            'jasa_total' => 20000, 'total_bayar' => 1020000, 'status' => 'disetujui',
        ]);
        $p = PinjamanCair::forceCreate([
            'pengajuan_id' => $aj->id, 'user_id' => $this->anggota->id, 'nama_anggota' => 'Budi', 'jenis' => 'bulanan', 'nominal' => 1000000, 'tenor' => 2,
            'jasa_total' => 20000, 'total_bayar' => 1020000, 'cicilan_per_bulan' => 510000, 'tanggal_cair' => '2026-12-01', 'metode_cair' => 'tunai', 'status' => 'aktif',
            'dicairkan_oleh_id' => $this->super->id, 'dicairkan_oleh_nama' => 'Super',
        ]);
        foreach (['perjanjian', 'piutang'] as $j) {
            $this->actingAs($this->super)->get(route('admin.laporan.surat', [$p, $j]))->assertOk();
        }
    }

    public function test_pengingat_halaman_dan_kirim_json(): void
    {
        foreach (['pengingat', 'shu', 'ringkasan'] as $j) {
            $this->actingAs($this->super)->get(route('admin.pengingat.index', ['jenis' => $j]))->assertOk();
        }
        $t = TemplateWa::where('jenis', 'ringkasan')->first();
        $r = $this->actingAs($this->super)->postJson(route('admin.pengingat.kirim'), [
            'user_id' => $this->anggota->id, 'template_id' => $t->id, 'jenis' => 'ringkasan',
        ]);
        $r->assertOk()->assertJson(['ok' => true]);
        $this->assertStringContainsString('https://wa.me/628129998888', $r->json('url'));
        $this->assertSame(1, LogPengingatWa::count());
    }

    public function test_template_kembali_ke_bawaan(): void
    {
        $t = TemplateWa::where('nama', 'Singkat')->first();
        $t->update(['isi' => 'diubah']);
        $this->actingAs($this->super)->post(route('admin.pengingat.template.bawaan', $t))->assertRedirect();
        $this->assertStringContainsString('{total}', $t->fresh()->isi);
    }
}
