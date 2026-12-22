<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CocokKasController;
use App\Http\Controllers\DanaLainController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\KonfigurasiController;
use App\Http\Controllers\NeracaController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PenarikanController;
use App\Http\Controllers\PengajuanAdminController;
use App\Http\Controllers\PengajuanAnggotaController;
use App\Http\Controllers\PengingatController;
use App\Http\Controllers\PermintaanDataController;
use App\Http\Controllers\PersetujuanController;
use App\Http\Controllers\PinjamanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\ShuController;
use App\Http\Controllers\SimpananController;
use App\Http\Controllers\VerifikasiController;
use App\Http\Middleware\MuatKonfigurasi;
use App\Http\Middleware\WajibGantiPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware(['guest', MuatKonfigurasi::class])->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.proses');

    // Langkah kedua login: kode 6 angka dari email
    Route::get('/verifikasi', [VerifikasiController::class, 'tampil'])->name('verifikasi.tampil');
    Route::post('/verifikasi', [VerifikasiController::class, 'periksa'])->middleware('throttle:20,1')->name('verifikasi.periksa');
    Route::post('/verifikasi/kirim-ulang', [VerifikasiController::class, 'kirimUlang'])->middleware('throttle:10,1')->name('verifikasi.kirim-ulang');
    Route::get('/verifikasi/batal', [VerifikasiController::class, 'batal'])->name('verifikasi.batal');
});

Route::middleware(['auth', MuatKonfigurasi::class, WajibGantiPassword::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', function () {
        return Auth::user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('anggota.dashboard');
    })->name('dashboard');

    // Profil: satu halaman untuk semua peran (SuperAdmin, Admin, Anggota)
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::put('/profil/password', [ProfilController::class, 'ubahPassword'])->name('profil.password');
    Route::delete('/profil/perangkat', [ProfilController::class, 'cabutSemuaPerangkat'])->name('profil.perangkat.cabut-semua');
    Route::delete('/profil/perangkat/{perangkat}', [ProfilController::class, 'cabutPerangkat'])->whereNumber('perangkat')->name('profil.perangkat.cabut');
    Route::post('/profil/pengajuan', [ProfilController::class, 'ajukanPerubahan'])->name('profil.pengajuan.simpan');
    Route::post('/profil/pengajuan/{pengajuan}/batal', [ProfilController::class, 'batalkanPengajuan'])->whereNumber('pengajuan')->name('profil.pengajuan.batal');
    Route::redirect('/anggota/profil', '/profil'); // alamat lama

    // Area Admin + SuperAdmin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        // Kelola Data Anggota
        Route::get('/anggota', [AnggotaController::class, 'index'])->name('anggota.index');
        Route::get('/anggota/tambah', [AnggotaController::class, 'create'])->name('anggota.create');
        Route::post('/anggota', [AnggotaController::class, 'store'])->name('anggota.store');
        Route::get('/anggota/{anggota}', [AnggotaController::class, 'show'])->name('anggota.show');
        Route::get('/anggota/{anggota}/edit', [AnggotaController::class, 'edit'])->name('anggota.edit');
        Route::put('/anggota/{anggota}', [AnggotaController::class, 'update'])->name('anggota.update');
        Route::post('/anggota/{anggota}/nonaktif', [AnggotaController::class, 'nonaktifkan'])->name('anggota.nonaktif');
        Route::post('/anggota/{anggota}/aktif', [AnggotaController::class, 'aktifkan'])->name('anggota.aktif');
        Route::post('/anggota/{anggota}/reset-password', [AnggotaController::class, 'resetPassword'])->name('anggota.reset');

        // Permintaan perubahan data akun (diajukan dari halaman Profil)
        Route::get('/permintaan-data', [PermintaanDataController::class, 'index'])->name('permintaan.index');
        Route::post('/permintaan-data/{pengajuan}/setujui', [PermintaanDataController::class, 'setujui'])->whereNumber('pengajuan')->name('permintaan.setujui');
        Route::post('/permintaan-data/{pengajuan}/tolak', [PermintaanDataController::class, 'tolak'])->whereNumber('pengajuan')->name('permintaan.tolak');

        // Simpanan
        Route::get('/simpanan-bulanan', [SimpananController::class, 'bulanan'])->name('simpanan-bulanan.index');
        Route::post('/simpanan-bulanan', [SimpananController::class, 'simpanBulanan'])->name('simpanan-bulanan.simpan');
        Route::get('/setoran', [SimpananController::class, 'setoran'])->name('setoran.index');
        Route::post('/setoran', [SimpananController::class, 'simpanSetoran'])->name('setoran.store');
        Route::get('/simpanan-data', [SimpananController::class, 'data'])->name('simpanan-data.index');
        Route::get('/simpanan-data/{anggota}', [SimpananController::class, 'detail'])->name('simpanan-data.show');

        // Tarik Simpanan
        Route::get('/penarikan', [PenarikanController::class, 'index'])->name('penarikan.index');
        Route::post('/penarikan', [PenarikanController::class, 'store'])->name('penarikan.store');

        // Pengajuan Pinjaman (pemeriksaan Admin)
        Route::get('/pengajuan', [PengajuanAdminController::class, 'index'])->name('pengajuan.index');
        Route::get('/pengajuan/{pengajuan}', [PengajuanAdminController::class, 'show'])->name('pengajuan.show');
        Route::post('/pengajuan/{pengajuan}/antrean', [PengajuanAdminController::class, 'antrean'])->name('pengajuan.antrean');
        Route::post('/pengajuan/{pengajuan}/tolak', [PengajuanAdminController::class, 'tolak'])->name('pengajuan.tolak');

        // Data Pinjaman (yang sudah cair)
        Route::get('/data-pinjaman', [PinjamanController::class, 'index'])->name('pinjaman.index');
        Route::get('/data-pinjaman/{pinjaman}', [PinjamanController::class, 'show'])->name('pinjaman.show');

        // Pembayaran Cicilan
        Route::get('/pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('/pembayaran/pratinjau', [PembayaranController::class, 'pratinjau'])->name('pembayaran.pratinjau');
        Route::post('/pembayaran', [PembayaranController::class, 'simpan'])->name('pembayaran.simpan');

        
        // Neraca Keuangan
        Route::get('/neraca', [NeracaController::class, 'index'])->name('neraca.index');

        // Riwayat Dana Koperasi (uang masuk dan keluar), satu menu dengan Neraca
        Route::get('/neraca/riwayat', [KeuanganController::class, 'riwayat'])->name('neraca.riwayat');

        // Biaya operasional dan pemasukan lain, Cocokkan Kas (satu menu dengan Neraca)
        Route::get('/neraca/dana-lain', [DanaLainController::class, 'index'])->name('neraca.dana-lain');
        Route::post('/neraca/dana-lain', [DanaLainController::class, 'store'])->name('neraca.dana-lain.simpan');
        Route::post('/neraca/dana-lain/{dana}/batal', [DanaLainController::class, 'batalkan'])->whereNumber('dana')->name('neraca.dana-lain.batal');
        Route::get('/neraca/cocok-kas/kas', [CocokKasController::class, 'kas'])->name('neraca.cocok-kas.kas');
        Route::post('/neraca/cocok-kas', [CocokKasController::class, 'store'])->name('neraca.cocok-kas.simpan');

        // Hitung SHU (per periode RAT)
        Route::get('/shu', [ShuController::class, 'index'])->name('shu.index');
        Route::post('/shu/{hasil}/bagikan', [ShuController::class, 'bagikan'])->whereNumber('hasil')->name('shu.bagikan');
        Route::post('/shu/periode/{periode}/bagikan-semua', [ShuController::class, 'bagikanSemua'])->whereNumber('periode')->name('shu.bagikan-semua');

        // Ekspor Laporan (cetak/PDF dan Excel)
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/neraca', [LaporanController::class, 'neraca'])->name('laporan.neraca');
        Route::get('/laporan/buku-kas', [LaporanController::class, 'bukuKas'])->name('laporan.buku-kas');
        Route::get('/laporan/simpanan', [LaporanController::class, 'simpanan'])->name('laporan.simpanan');
        Route::get('/laporan/piutang', [LaporanController::class, 'piutang'])->name('laporan.piutang');
        Route::get('/laporan/shu', [LaporanController::class, 'shu'])->name('laporan.shu');
        Route::post('/laporan/catat', [LaporanController::class, 'catat'])->name('laporan.catat');
        Route::get('/laporan/pinjaman/{pinjaman}/{jenis}', [LaporanController::class, 'surat'])->name('laporan.surat');

        // Pengingat WhatsApp dan template pesannya
        Route::get('/pengingat-wa', [PengingatController::class, 'index'])->name('pengingat.index');
        Route::post('/pengingat-wa/kirim', [PengingatController::class, 'kirim'])->name('pengingat.kirim');
        Route::get('/pengingat-wa/template/baru', [PengingatController::class, 'templateBaru'])->name('pengingat.template.baru');
        Route::post('/pengingat-wa/template', [PengingatController::class, 'templateSimpan'])->name('pengingat.template.simpan');
        Route::get('/pengingat-wa/template/{template}/edit', [PengingatController::class, 'templateEdit'])->name('pengingat.template.edit');
        Route::put('/pengingat-wa/template/{template}', [PengingatController::class, 'templateUbah'])->name('pengingat.template.ubah');
        Route::post('/pengingat-wa/template/{template}/bawaan', [PengingatController::class, 'templateBawaan'])->name('pengingat.template.bawaan');
        Route::delete('/pengingat-wa/template/{template}', [PengingatController::class, 'templateHapus'])->name('pengingat.template.hapus');

        // Khusus SuperAdmin
        Route::middleware('role:superadmin')->group(function () {
            Route::post('/shu/tutup', [ShuController::class, 'tutup'])->name('shu.tutup');
            Route::delete('/shu/periode/{periode}', [ShuController::class, 'buka'])->whereNumber('periode')->name('shu.buka');

            Route::get('/persetujuan', [PersetujuanController::class, 'index'])->name('persetujuan.index');
            Route::post('/persetujuan/{pengajuan}/setujui', [PersetujuanController::class, 'setujui'])->name('persetujuan.setujui');
            Route::post('/persetujuan/{pengajuan}/tolak', [PersetujuanController::class, 'tolak'])->name('persetujuan.tolak');

            Route::get('/akun', [AkunController::class, 'index'])->name('akun.index');
            Route::post('/akun/{akun}/jadikan-admin', [AkunController::class, 'jadikanAdmin'])->name('akun.jadikan');
            Route::post('/akun/{akun}/copot-admin', [AkunController::class, 'copotAdmin'])->name('akun.copot');
            Route::post('/akun/{akun}/jabatan', [AkunController::class, 'ubahJabatan'])->name('akun.jabatan');
            Route::post('/akun/{akun}/reset-password', [AkunController::class, 'resetPassword'])->name('akun.reset');
            Route::post('/akun/{akun}/serah-terima', [AkunController::class, 'serahTerima'])->name('akun.serah-terima');

            // Konfigurasi Sistem
            Route::get('/konfigurasi', [KonfigurasiController::class, 'index'])->name('konfigurasi.index');
            Route::put('/konfigurasi', [KonfigurasiController::class, 'update'])->name('konfigurasi.update');
            Route::post('/konfigurasi/kategori', [KonfigurasiController::class, 'kategoriSimpan'])->name('konfigurasi.kategori.simpan');
            Route::put('/konfigurasi/kategori/{kategori}', [KonfigurasiController::class, 'kategoriUbah'])->whereNumber('kategori')->name('konfigurasi.kategori.ubah');
            Route::post('/konfigurasi/kategori/{kategori}/aktif', [KonfigurasiController::class, 'kategoriAktif'])->whereNumber('kategori')->name('konfigurasi.kategori.aktif');
            Route::put('/konfigurasi/periode-shu', [KonfigurasiController::class, 'periodeUbah'])->name('konfigurasi.periode.ubah');
        });
    });

    // Area Anggota (Admin juga boleh, SuperAdmin tidak)
    Route::middleware('role:anggota')->prefix('anggota')->name('anggota.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'anggota'])->name('dashboard');

        Route::get('/simulasi', [PengajuanAnggotaController::class, 'simulasi'])->name('simulasi.index');
        Route::get('/ajukan', [PengajuanAnggotaController::class, 'ajukan'])->name('ajukan.index');
        Route::post('/ajukan', [PengajuanAnggotaController::class, 'simpan'])->name('ajukan.store');
        Route::get('/pengajuan', [PengajuanAnggotaController::class, 'index'])->name('pengajuan.index');
        Route::post('/pengajuan/{pengajuan}/batal', [PengajuanAnggotaController::class, 'batal'])->name('pengajuan.batal');
        Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
    });
});