<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekRole
{
    public function handle(Request $request, Closure $next, string $peran): Response
    {
        $user = $request->user();

        $boleh = match ($peran) {
            'superadmin' => $user->isSuperadmin(),
            'admin'      => $user->isAdmin(),
            'anggota'    => $user->role === 'anggota',
            default      => false,
        };

        if (! $boleh) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        // Ingat area terakhir yang dibuka, supaya halaman bersama (misalnya Profil)
        // menampilkan menu yang sesuai: menu Admin atau menu Anggota.
        if ($peran === 'admin' || $peran === 'anggota') {
            $request->session()->put('mode_menu', $peran);
        }

        return $next($request);
    }
}