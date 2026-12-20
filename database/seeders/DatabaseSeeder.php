<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // [nama lengkap, username, NIP, no HP, jabatan, role, is_admin]
        $akunAwal = [
            ['Super Admin 1', 'superadmin1', null, '081200000001', 'Administrator Sistem', 'superadmin', false],
            ['Super Admin 2', 'superadmin2', null, '081200000002', 'Administrator Sistem', 'superadmin', false],
            ['Admin Contoh', 'admin1', '198001012005011001', '081200000003', 'Bendahara 1', 'anggota', true],
            ['Anggota Contoh 1', 'anggota1', '198505052010012002', '081200000004', 'Anggota', 'anggota', false],
            ['Anggota Contoh 2', 'anggota2', null, '081200000005', 'Anggota', 'anggota', false],
        ];

        foreach ($akunAwal as [$nama, $username, $nip, $hp, $jabatan, $role, $isAdmin]) {
            $user = new User([
                'nama_lengkap' => $nama,
                'username'     => $username,
                'nip'          => $nip,
                'no_hp'        => $hp,
                'jabatan'      => $jabatan,
                'role'         => $role,
                'is_admin'     => $isAdmin,
                'status'       => 'aktif',
            ]);

            // Password awal = nomor HP
            $user->setPasswordBaru($hp);
            $user->save();
        }
    }
}