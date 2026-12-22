<?php

namespace App\Http\Middleware;

use App\Support\Konfigurasi;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Sebelum halaman dibuka, pengaturan dari menu Konfigurasi Sistem dimuat dan menimpa angka bawaan di config
class MuatKonfigurasi
{
    public function handle(Request $request, Closure $next): Response
    {
        Konfigurasi::muat();

        return $next($request);
    }
}
