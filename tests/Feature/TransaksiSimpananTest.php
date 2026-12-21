<?php

namespace Tests\Feature;

use App\Models\PenarikanSimpanan;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiSimpananTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $siti;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-21 09:00:00');
        $this->admin = $this->buat('Bendahara', 'superadmin');
        $this->siti = $this->buat('Siti Aisyah');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function buat(string $nama, string $role = 'anggota', string $status = 'aktif'): User
    {
        return User::forceCreate([
            'nama_lengkap' => $nama, 'username' => 'u' . md5($nama . $role), 'password' => bcrypt('x'),
            'no_hp' => '0812', 'jabatan' => 'Guru', 'role' => $role, 'is_admin' => false, 'status' => $status,
        ]);
    }

    private function trx(User $u, string $jenis, int $nominal, string $status = 'lunas', int $bulan = 12): TransaksiSimpanan
    {
        return TransaksiSimpanan::create([
            'user_id' => $u->id, 'nama_anggota' => $u->nama_lengkap, 'jenis' => $jenis, 'nominal' => $nominal,
            'bulan' => $bulan, 'tahun' => 2026, 'status' => $status,
            'tanggal' => $status === 'lunas' ? "2026-$bulan-05" : null, 'dicatat_oleh_nama' => 'Bendahara',
        ]);
    }

    private function tarik(User $u, string $jenis, int $nominal): PenarikanSimpanan
    {
        return PenarikanSimpanan::create([
            'user_id' => $u->id, 'nama_anggota' => $u->nama_lengkap, 'jenis' => $jenis, 'nominal' => $nominal,
            'tanggal' => '2026-12-10', 'keterangan' => 'Pindah tugas', 'dicatat_oleh_nama' => 'Bendahara',
        ]);
    }

    public function test_halaman_setor_dan_tarik_memilih_anggota_dari_tautan(): void
    {
        $this->actingAs($this->admin)->get(route('admin.setoran.index', ['anggota' => $this->siti->id]))
            ->assertOk()->assertSee('value="' . $this->siti->id . '"', false);
        $this->actingAs($this->admin)->get(route('admin.penarikan.index', ['anggota' => $this->siti->id]))
            ->assertOk()->assertSee('value="' . $this->siti->id . '"', false);
    }

    public function test_riwayat_setor_dan_tarik_tidak_dibatasi_sepuluh_baris(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->trx($this->siti, 'sukarela', 1000 + $i, 'lunas', 12);
            $this->tarik($this->siti, 'sukarela', 100 + $i);
        }
        $this->actingAs($this->admin)->get(route('admin.setoran.index'))->assertOk()->assertViewHas('terbaru', fn ($t) => $t->count() === 15);
        $this->actingAs($this->admin)->get(route('admin.penarikan.index'))->assertOk()->assertViewHas('terbaru', fn ($t) => $t->count() === 15);
    }

    public function test_setoran_dan_penarikan_tetap_tersimpan_dengan_aturan_lama(): void
    {
        $this->actingAs($this->admin)->post(route('admin.setoran.store'), [
            'user_id' => $this->siti->id, 'jenis' => 'pokok', 'nominal' => 50000, 'tanggal' => '2026-12-20',
        ])->assertRedirect(route('admin.setoran.index'));
        $this->assertSame(50000, $this->siti->fresh()->saldoSimpanan()['pokok']);

        // Pokok kedua ditolak
        $this->actingAs($this->admin)->post(route('admin.setoran.store'), [
            'user_id' => $this->siti->id, 'jenis' => 'pokok', 'nominal' => 50000, 'tanggal' => '2026-12-20',
        ])->assertSessionHas('error');
        $this->assertSame(1, TransaksiSimpanan::count());

        // Penarikan melebihi saldo ditolak, yang sesuai saldo berhasil (pinjaman aktif tidak menghalangi)
        $this->actingAs($this->admin)->post(route('admin.penarikan.store'), [
            'user_id' => $this->siti->id, 'jenis' => 'pokok', 'nominal' => 60000, 'tanggal' => '2026-12-20', 'keterangan' => 'Pensiun',
        ])->assertSessionHas('error');
        $this->actingAs($this->admin)->post(route('admin.penarikan.store'), [
            'user_id' => $this->siti->id, 'jenis' => 'pokok', 'nominal' => 50000, 'tanggal' => '2026-12-20', 'keterangan' => 'Pensiun',
        ])->assertSessionHas('sukses');
        $this->assertSame(0, $this->siti->fresh()->saldoSimpanan()['pokok']);
    }

    public function test_data_simpanan_menampilkan_saldo_riwayat_dan_tombol_cepat(): void
    {
        $this->trx($this->siti, 'wajib', 25000);
        $this->trx($this->siti, 'shr', 10000);
        $this->tarik($this->siti, 'wajib', 5000);
        $nonaktif = $this->buat('Pak Lama', 'anggota', 'nonaktif');
        $this->trx($nonaktif, 'wajib', 30000);

        $r = $this->actingAs($this->admin)->get(route('admin.simpanan-data.index', ['bulan' => 12, 'tahun' => 2026]));
        $r->assertOk()
            ->assertSee('Saldo Anggota')->assertSee('Riwayat Transaksi')
            ->assertSee(route('admin.setoran.index', ['anggota' => $this->siti->id]), false)
            ->assertSee(route('admin.penarikan.index', ['anggota' => $this->siti->id]), false)
            ->assertDontSee(route('admin.setoran.index', ['anggota' => $nonaktif->id]), false)
            ->assertViewHas('riwayat', fn ($x) => $x->count() === 4)
            ->assertViewHas('daftar', fn ($d) => $d->count() === 2)
            ->assertViewHas('totalJenis', fn ($t) => $t['wajib'] === 50000 && $t['shr'] === 10000);
    }

    public function test_data_simpanan_filter_jenis_dan_panah_bulan(): void
    {
        $this->trx($this->siti, 'wajib', 25000);
        $this->trx($this->siti, 'shr', 10000);

        $this->actingAs($this->admin)->get(route('admin.simpanan-data.index', ['bulan' => 12, 'tahun' => 2026, 'jenis' => 'shr']))
            ->assertOk()
            ->assertViewHas('riwayat', fn ($x) => $x->count() === 1 && $x[0]['jenis'] === 'SHR')
            ->assertViewHas('sebelumnya', [11, 2026])
            ->assertViewHas('berikutnya', null);

        $this->actingAs($this->admin)->get(route('admin.simpanan-data.index', ['bulan' => 1, 'tahun' => 2026]))
            ->assertViewHas('sebelumnya', [12, 2025])->assertViewHas('berikutnya', [2, 2026]);
    }

    public function test_detail_memuat_semua_riwayat_dengan_tanggal_dan_keterangan_terpisah(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->trx($this->siti, 'sukarela', 1000, 'lunas', 12);
        }
        $this->trx($this->siti, 'wajib', 25000, 'lunas', 11);
        $this->trx($this->siti, 'shr', 10000, 'belum', 12);

        $r = $this->actingAs($this->admin)->get(route('admin.simpanan-data.show', $this->siti));
        $r->assertOk()
            ->assertViewHas('riwayat', fn ($x) => $x->count() === 122)
            ->assertSee('Iuran November 2026')
            ->assertSee('Belum dibayar')
            ->assertSee('<th>Tanggal</th>', false)
            ->assertDontSee('<th>Waktu</th>', false);
    }

    public function test_bulanan_memakai_kotak_centang_semua(): void
    {
        $this->actingAs($this->admin)->get(route('admin.simpanan-bulanan.index'))
            ->assertOk()->assertSee('id="cekSemua"', false)->assertDontSee('id="tandaiSemua"', false);
    }

    public function test_anggota_biasa_tidak_bisa_membuka_halaman_ini(): void
    {
        foreach (['admin.setoran.index', 'admin.penarikan.index', 'admin.simpanan-data.index'] as $rute) {
            $this->actingAs($this->siti)->get(route($rute))->assertForbidden();
        }
    }
}