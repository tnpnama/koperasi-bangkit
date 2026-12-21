<?php

namespace Tests\Feature;

use App\Models\PembayaranPinjaman;
use App\Models\PinjamanCair;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use App\Support\Potongan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimpananBulananTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-21 09:00:00');

        $this->admin = $this->buatUser('Bendahara', 'superadmin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buatUser(string $nama, string $role = 'anggota'): User
    {
        return User::forceCreate([
            'nama_lengkap' => $nama,
            'username'     => strtolower(str_replace(' ', '', $nama)) . random_int(100, 999),
            'password'     => bcrypt('rahasia123'),
            'no_hp'        => '08123456789',
            'jabatan'      => 'Guru',
            'role'         => $role,
            'is_admin'     => false,
            'status'       => 'aktif',
        ]);
    }

    private function pinjaman(User $u, string $jenis): PinjamanCair
    {
        static $no = 1;

        $p = PinjamanCair::create([
            'pengajuan_id' => $no++, 'user_id' => $u->id, 'nama_anggota' => $u->nama_lengkap,
            'jenis' => $jenis, 'nominal' => 3000000, 'tenor' => 10, 'jasa_total' => 450000,
            'total_bayar' => 3450000, 'cicilan_per_bulan' => 345000, 'tanggal_cair' => '2026-11-01',
            'metode_cair' => 'tunai', 'status' => 'aktif',
            'dicairkan_oleh_id' => $this->admin->id, 'dicairkan_oleh_nama' => 'Bendahara',
        ]);
        $p->cicilan()->create([
            'ke' => 1, 'jatuh_tempo' => '2026-12-10', 'jumlah' => 345000, 'pokok_bagian' => 300000,
        ]);

        return $p;
    }

    private function simpan(array $lunas, array $shr = [], int $bulan = 12, int $tahun = 2026)
    {
        return $this->actingAs($this->admin)->post(route('admin.simpanan-bulanan.simpan'), [
            'bulan' => $bulan, 'tahun' => $tahun, 'lunas' => $lunas, 'shr' => $shr,
        ]);
    }

    private function baris(User $u, string $jenis, int $bulan = 12, int $tahun = 2026): ?TransaksiSimpanan
    {
        return TransaksiSimpanan::where(['user_id' => $u->id, 'jenis' => $jenis, 'bulan' => $bulan, 'tahun' => $tahun])->first();
    }

    public function test_halaman_tampil(): void
    {
        $this->buatUser('Siti Aisyah');

        $this->actingAs($this->admin)->get(route('admin.simpanan-bulanan.index'))
            ->assertOk()->assertSee('Siti Aisyah')->assertSee('id="cekSemua"', false);
    }

    public function test_yang_sudah_lunas_terkunci_dan_tidak_bisa_diubah(): void
    {
        $a = $this->buatUser('Anggota A');
        $b = $this->buatUser('Anggota B');

        // Simpan pertama: A lunas, B belum dibayar
        $this->simpan([$a->id], [$a->id => '15.000', $b->id => '10.000'])->assertSessionHas('sukses');
        $this->assertSame('lunas', $this->baris($a, 'wajib')->status);
        $this->assertSame(15000, (int) $this->baris($a, 'shr')->nominal);
        $this->assertSame('belum', $this->baris($b, 'wajib')->status);

        // Simpan kedua: coba melepas centang A dan mengubah SHR-nya; B dibayar
        $this->simpan([$b->id], [$a->id => '99.000', $b->id => '20.000']);

        $this->assertSame('lunas', $this->baris($a, 'wajib')->status, 'A harus tetap lunas');
        $this->assertSame('lunas', $this->baris($a, 'shr')->status);
        $this->assertSame(15000, (int) $this->baris($a, 'shr')->nominal, 'Nominal A tidak boleh berubah');
        $this->assertSame('lunas', $this->baris($b, 'wajib')->status);
        $this->assertSame(20000, (int) $this->baris($b, 'shr')->nominal);
    }

    public function test_shr_mengikuti_nominal_bulan_lalu(): void
    {
        $a = $this->buatUser('Anggota A');
        TransaksiSimpanan::create([
            'user_id' => $a->id, 'nama_anggota' => 'Anggota A', 'jenis' => 'shr', 'nominal' => 30000,
            'bulan' => 11, 'tahun' => 2026, 'tanggal' => '2026-11-25', 'status' => 'lunas',
            'dicatat_oleh_nama' => 'Bendahara',
        ]);

        $this->actingAs($this->admin)->get(route('admin.simpanan-bulanan.index'))->assertSee('value="30.000"', false);

        // Tanpa mengisi SHR, nominal bulan lalu yang dipakai
        $this->simpan([$a->id]);
        $this->assertSame(30000, (int) $this->baris($a, 'shr')->nominal);
    }

    public function test_hanya_pinjaman_bulanan_yang_ikut_dipotong(): void
    {
        $a = $this->buatUser('Anggota A');
        $b = $this->buatUser('Anggota B');
        $this->pinjaman($a, 'bulanan');
        $this->pinjaman($b, 'sebrakan');

        $tagihan = Potongan::semua();
        $this->assertArrayHasKey($a->id, $tagihan);
        $this->assertArrayNotHasKey($b->id, $tagihan);

        // Cicilan sudah lewat jatuh tempo, jadi tagihannya termasuk denda
        $diharapkan = $tagihan[$a->id]['total'];
        $this->assertGreaterThanOrEqual(345000, $diharapkan);

        $this->simpan([$a->id, $b->id]);

        $this->assertSame($diharapkan, (int) PembayaranPinjaman::where('user_id', $a->id)->sum('jumlah'));
        $this->assertSame(0, PembayaranPinjaman::where('user_id', $b->id)->count());
    }

    public function test_cicilan_tidak_dibayar_dua_kali(): void
    {
        $a = $this->buatUser('Anggota A');
        $this->pinjaman($a, 'bulanan');

        $this->simpan([$a->id]);
        $this->simpan([$a->id]);

        $this->assertSame(1, PembayaranPinjaman::where('user_id', $a->id)->count());
    }

    public function test_periode_masa_depan_ditolak(): void
    {
        Carbon::setTestNow('2026-06-15 09:00:00');
        $a = $this->buatUser('Anggota A');

        // Desember 2026 belum berjalan pada pertengahan Juni 2026
        $this->simpan([$a->id], [], 12, 2026)->assertSessionHas('error');
        $this->assertSame(0, TransaksiSimpanan::count());
    }

    public function test_nominal_shr_terlalu_besar_ditolak(): void
    {
        $a = $this->buatUser('Anggota A');

        $this->simpan([$a->id], [$a->id => '99999999999'])->assertSessionHas('error');
        $this->assertSame(0, TransaksiSimpanan::count());
    }
}