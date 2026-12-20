<?php

namespace App\Providers;

use App\Models\PengajuanPinjaman;
use App\Support\PerubahanData;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Angka pemberitahuan (badge menu dan lonceng) untuk layout utama
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $perluReview = 0;
            $perluSetuju = 0;
            $perluData = 0;

            if ($user && $user->isAdmin() && ! request()->routeIs('anggota.*')) {
                $perluReview = PengajuanPinjaman::where('status', 'menunggu_review')->count();
                $perluData = PerubahanData::menungguUntuk($user)->count();

                if ($user->isSuperadmin()) {
                    $perluSetuju = PengajuanPinjaman::where('status', 'disetujui_admin')->count();
                }
            }

            $view->with(compact('perluReview', 'perluSetuju', 'perluData'));
        });
    }
}