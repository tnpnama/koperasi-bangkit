<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'nama_lengkap',
        'username',
        'nip',
        'no_hp',
        'email',
        'jabatan',
        'role',
        'is_admin',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'harus_ganti_password' => 'boolean',
        ];
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    // Admin = anggota yang diberi status admin. SuperAdmin juga punya akses admin.
    public function isAdmin(): bool
    {
        return $this->isSuperadmin() || $this->is_admin;
    }

    // Label peran untuk tampilan: SuperAdmin, Admin, atau Anggota
    public function labelPeran(): string
    {
        return $this->isSuperadmin() ? 'SuperAdmin' : ($this->is_admin ? 'Admin' : 'Anggota');
    }

    // Akun SuperAdmin adalah kursi sistem yang diwariskan, jadi jabatannya label tetap.
    // Jabatan pengurus (Ketua, Sekretaris, dst) melekat di akun anggotanya.
    public function jabatanTampil(): string
    {
        return $this->isSuperadmin() ? 'Administrator Sistem' : (string) $this->jabatan;
    }

    // Inisial untuk avatar: huruf depan dua kata pertama nama, gelar seperti "Drs." atau "S.Pd." dilewati
    public function inisial(): string
    {
        // Gelar belakang biasanya setelah koma ("Budi Santoso, M.Pd."), gelar depan berakhiran titik ("Drs.")
        $nama = trim(explode(',', (string) $this->nama_lengkap)[0]);
        $kata = preg_split('/\s+/u', $nama, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $kata = array_values(array_filter($kata, fn ($k) => ! str_contains($k, '.')));

        if (! $kata) {
            return mb_strtoupper(mb_substr(trim((string) $this->nama_lengkap), 0, 1)) ?: '?';
        }

        $hasil = mb_substr($kata[0], 0, 1);
        if (isset($kata[1])) {
            $hasil .= mb_substr($kata[1], 0, 1);
        }

        return mb_strtoupper($hasil);
    }

    // Warna avatar tetap untuk satu akun (berdasarkan id, jadi tidak berubah walau nama diganti)
    public function warnaAvatar(): string
    {
        $warna = ['#8a2478', '#6b2a7e', '#6a4fa3', '#2d73b0', '#1f7a8c', '#2f8a58', '#b97512', '#a3304f'];

        return $warna[((int) $this->id) % count($warna)];
    }

    // Akun yang punya email memakai verifikasi login 2 langkah
    public function punyaEmail(): bool
    {
        return filled($this->email);
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }

    // Dipakai setiap kali password dibuat atau diubah. Password tidak pernah disimpan dalam bentuk yang bisa dibaca.
    // $wajibGanti = true untuk password awal atau hasil reset: pemilik akun harus menggantinya saat login pertama.
    public function setPasswordBaru(string $password, bool $wajibGanti = false): void
    {
        $this->password = $password;
        $this->harus_ganti_password = $wajibGanti;
    }

    // Apakah $pelaku boleh mengubah, mereset, atau menonaktifkan akun ini lewat Kelola Data Anggota?
    //   - hanya akun anggota (SuperAdmin dikelola lewat Kelola Akun)
    //   - tidak boleh akun sendiri (diubah lewat Profil)
    //   - akun Admin hanya oleh SuperAdmin, akun anggota biasa oleh Admin atau SuperAdmin
    public function bolehDikelolaOleh(self $pelaku): bool
    {
        if ($this->role !== 'anggota' || (int) $this->id === (int) $pelaku->id) {
            return false;
        }

        return $this->is_admin ? $pelaku->isSuperadmin() : $pelaku->isAdmin();
    }

    // Urutan daftar akun: SuperAdmin, lalu Admin, lalu anggota. Di tiap kelompok mengikuti urutan jabatan
    // di config/koperasi.php (yang paling atas tampil lebih dulu), lalu nama A-Z.
    public function scopeUrutanHierarki($query, string $arah = 'asc')
    {
        $jabatan = array_values(config('koperasi.jabatan'));
        $kasus = 'CASE jabatan';
        $isi = [];
        foreach ($jabatan as $i => $nama) {
            $kasus .= ' WHEN ? THEN ' . $i;
            $isi[] = $nama;
        }
        $kasus .= ' ELSE ' . count($jabatan) . ' END';

        // 'asc' = SuperAdmin, Admin (Pembina ... Badan Pemeriksa), lalu anggota. 'desc' = kebalikannya.
        $balik = $arah === 'desc';

        return $query
            ->orderByRaw("role = 'superadmin' " . ($balik ? 'ASC' : 'DESC'))
            ->orderBy('is_admin', $balik ? 'asc' : 'desc')
            ->orderByRaw($kasus . ($balik ? ' DESC' : ' ASC'), $isi)
            ->orderBy('nama_lengkap');
    }

    public function transaksiSimpanan(): HasMany
    {
        return $this->hasMany(TransaksiSimpanan::class);
    }

    public function penarikanSimpanan(): HasMany
    {
        return $this->hasMany(PenarikanSimpanan::class);
    }

    // Saldo simpanan = setoran yang lunas - penarikan, per jenis
    public function saldoSimpanan(): array
    {
        $masuk = $this->transaksiSimpanan()
            ->where('status', 'lunas')
            ->selectRaw('jenis, SUM(nominal) as total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis');

        $keluar = $this->penarikanSimpanan()
            ->selectRaw('jenis, SUM(nominal) as total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis');

        $hasil = [];
        foreach (['pokok', 'wajib', 'shr', 'sukarela'] as $jenis) {
            $hasil[$jenis] = (int) ($masuk[$jenis] ?? 0) - (int) ($keluar[$jenis] ?? 0);
        }
        $hasil['total'] = array_sum($hasil);

        return $hasil;
    }
}