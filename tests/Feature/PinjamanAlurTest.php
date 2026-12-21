<?php

namespace Tests\Feature;

use App\Models\PengajuanPinjaman;
use App\Models\PinjamanCair;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PinjamanAlurTest extends TestCase
{
    use RefreshDatabase;

    private function buat(string $nama, string $role = 'anggota', bool $admin = false): User
    {
        return User::forceCreate([
            'nama_lengkap' => $nama, 'username' => 'u' . md5($nama), 'password' => bcrypt('x'),
            'no_hp' => '0812', 'jabatan' => 'Guru', 'role' => $role, 'is_admin' => $admin, 'status' => 'aktif',
        ]);
    }

    private function ajukan(User $u, int $nominal = 1000000): PengajuanPinjaman
    {
        $this->actingAs($u)->post('/anggota/ajukan', ['jenis' => 'bulanan', 'nominal' => $nominal, 'tenor' => 10])
            ->assertSessionHasNoErrors();

        return PengajuanPinjaman::where('user_id', $u->id)->latest('id')->firstOrFail();
    }

    public function test_alur_antrean_prioritas_dan_hak_akses(): void
    {
        $super = $this->buat('Ketua', 'superadmin');
        $admin = $this->buat('Bendahara', 'anggota', true);
        $a = $this->buat('Ani');
        $b = $this->buat('Budi');
        TransaksiSimpanan::create(['user_id' => $a->id, 'nama_anggota' => 'Ani', 'jenis' => 'sukarela', 'nominal' => 1500000,
            'bulan' => now()->month, 'tahun' => now()->year, 'status' => 'lunas', 'tanggal' => now(), 'dicatat_oleh_nama' => 'x']);

        // Bulanan wajib 10 kali
        $this->actingAs($a)->post('/anggota/ajukan', ['jenis' => 'bulanan', 'nominal' => 1000000, 'tenor' => 5])->assertSessionHasErrors();

        $pa = $this->ajukan($a);
        $pb = $this->ajukan($b);
        foreach ([$pa, $pb] as $p) {
            $this->actingAs($admin)->get("/admin/pengajuan/{$p->id}")->assertOk();
            $this->actingAs($admin)->post("/admin/pengajuan/{$p->id}/antrean");
        }

        $isi = ['tanggal' => now()->toDateString(), 'metode' => 'tunai'];
        $this->actingAs($admin)->get('/admin/persetujuan')->assertForbidden();
        $this->actingAs($admin)->post("/admin/persetujuan/{$pa->id}/setujui", $isi)->assertForbidden();
        $this->actingAs($admin)->post("/admin/pengajuan/{$pa->id}/tolak", ['catatan' => 'x']);
        $this->assertSame('antrean', $pa->fresh()->status);

        $this->actingAs($super)->get('/admin/persetujuan')->assertOk()->assertSee('Budi');
        $this->actingAs($super)->get("/admin/pengajuan/{$pb->id}")->assertOk();

        // Antrean kedua tanpa alasan ditolak sistem, dengan alasan berhasil
        $this->actingAs($super)->post("/admin/persetujuan/{$pb->id}/setujui", $isi);
        $this->assertSame('antrean', $pb->fresh()->status);
        $this->actingAs($super)->post("/admin/persetujuan/{$pb->id}/setujui", $isi + ['alasan_prioritas' => 'Darurat']);
        $this->assertSame('cair', $pb->fresh()->status);
        $this->assertSame('Darurat', $pb->fresh()->alasan_prioritas);

        // Dana tinggal 500 ribu: antrean pertama tidak bisa dicairkan
        $this->actingAs($super)->post("/admin/persetujuan/{$pa->id}/setujui", $isi);
        $this->assertSame('antrean', $pa->fresh()->status);

        $pinjaman = PinjamanCair::firstOrFail();
        $this->assertCount(10, $pinjaman->cicilan);

        foreach (['/admin/dashboard', '/admin/persetujuan', '/admin/pengajuan', '/admin/data-pinjaman',
            "/admin/data-pinjaman/{$pinjaman->id}", '/admin/pembayaran', '/admin/neraca'] as $url) {
            $this->actingAs($super)->get($url)->assertOk();
        }
        foreach (['/anggota/dashboard', '/anggota/pengajuan', '/anggota/ajukan', '/anggota/simulasi'] as $url) {
            $this->actingAs($a)->get($url)->assertOk();
        }

        $this->actingAs($super)->post('/admin/pembayaran', ['pinjaman_id' => $pinjaman->id, 'tanggal' => now()->toDateString(), 'jumlah' => '115000', 'sumber' => 'tunai']);
        $this->assertSame(115000, (int) $pinjaman->pembayaran()->sum('jumlah'));
    }
}
