<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Crypt;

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
        'password_terlihat',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_admin' => 'boolean',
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

    // Akun yang punya email memakai verifikasi login 2 langkah
    public function punyaEmail(): bool
    {
        return filled($this->email);
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }

    // Dipakai setiap kali password dibuat atau diubah
    public function setPasswordBaru(string $passwordAsli): void
    {
        $this->password = $passwordAsli;
        $this->password_terlihat = Crypt::encryptString($passwordAsli);
    }

    // Dipakai halaman Kelola Akun agar Admin bisa melihat password
    public function getPasswordAsli(): ?string
    {
        return $this->password_terlihat
            ? Crypt::decryptString($this->password_terlihat)
            : null;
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