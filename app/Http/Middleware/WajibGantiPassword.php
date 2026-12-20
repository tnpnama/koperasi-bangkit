<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Akun dengan password awal atau hasil reset hanya boleh membuka Profil (untuk ganti password) dan keluar.
class WajibGantiPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->harus_ganti_password && ! $request->routeIs('profil.index', 'profil.password', 'logout')) {
            return redirect()->route('profil.index');
        }

        return $next($request);
    }
}
