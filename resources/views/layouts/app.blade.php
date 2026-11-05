@php
    $u = auth()->user();
    $labelRole = $u->isSuperadmin() ? 'SuperAdmin' : ($u->is_admin ? 'Admin' : 'Anggota');
    $modeAnggota = request()->routeIs('anggota.*');
    $adaLogo = file_exists(public_path('images/logo.png'));

    // Format item: [nama menu, ikon, nama rute (null = belum tersedia), khusus superadmin?]
    $menuAdmin = [
        ['id' => 'g-koperasi', 'judul' => 'Manajemen Koperasi', 'item' => [
            ['Dashboard', 'bi-house-door-fill', 'admin.dashboard'],
        ]],
        ['id' => 'g-anggota', 'judul' => 'Manajemen Anggota', 'item' => [
            ['Kelola Data Anggota', 'bi-people', 'admin.anggota.index'],
        ]],
        ['id' => 'g-simpanan', 'judul' => 'Transaksi Simpanan', 'item' => [
            ['Input Simpanan Bulanan', 'bi-wallet2', 'admin.simpanan-bulanan.index'],
            ['Setor Simpanan', 'bi-piggy-bank', 'admin.setoran.index'],
            ['Tarik Simpanan', 'bi-cash-coin', 'admin.penarikan.index'],
            ['Data Simpanan', 'bi-database', 'admin.simpanan-data.index'],
        ]],
        ['id' => 'g-pinjaman', 'judul' => 'Transaksi Pinjaman', 'item' => [
            ['Persetujuan Pinjaman', 'bi-list-check', 'admin.persetujuan.index'],
            ['Pengajuan Pinjaman', 'bi-journal-plus', 'admin.pengajuan.index'],
            ['Data Pinjaman', 'bi-folder2-open', 'admin.pinjaman.index'],
            ['Pembayaran Cicilan', 'bi-cash-stack', 'admin.pembayaran.index'],
        ]],
        ['id' => 'g-laporan', 'judul' => 'Laporan', 'item' => [
            ['Neraca Keuangan', 'bi-bar-chart-line', 'admin.neraca.index'],
            ['Hitung SHU', 'bi-calculator', 'admin.shu.index'],
            ['Ekspor Laporan', 'bi-file-earmark-arrow-down', 'admin.laporan.index'],
            ['Pengingat WhatsApp', 'bi-whatsapp', 'admin.pengingat.index'],
        ]],
        ['id' => 'g-master', 'judul' => 'Data Master', 'super' => true, 'item' => [
            ['Kelola Akun Pengguna', 'bi-person-gear', 'admin.akun.index'],
            ['Konfigurasi Sistem', 'bi-sliders', 'admin.konfigurasi.index'],
        ]],
    ];

    $menuAnggota = [
        ['id' => 'g-menu-anggota', 'judul' => 'Menu Anggota', 'item' => [
            ['Dashboard', 'bi-house-door-fill', 'anggota.dashboard'],
            ['Ajukan Pinjaman', 'bi-journal-plus', 'anggota.ajukan.index'],
            ['Pengajuan Saya', 'bi-hourglass-split', 'anggota.pengajuan.index'],
            ['Simulasi Pinjaman', 'bi-calculator', 'anggota.simulasi.index'],
            ['Riwayat', 'bi-clock-history', 'anggota.riwayat.index'],
            ['Profil', 'bi-person-circle', 'anggota.profil.index'],
        ]],
    ];

    $menu = $modeAnggota ? $menuAnggota : $menuAdmin;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --ungu: #6d3f80;
            --ungu-tua: #2f2145;
            --nila: #29306a;
            --kuning: #e6b83c;
            --biru: #3d7db5;
            --oranye: #e29a2e;
            --hijau: #3ea56b;
            --garis: #d6d6e2;
        }
        body { background: #f7f7fb; }

        /* ===== Sidebar ===== */
        .sidebar { width: 260px; background: var(--nila); color: #fff; height: 100vh; position: fixed; top: 0; left: 0; overflow-y: auto; }
        .brand { background: var(--ungu); height: 76px; padding: 0 16px; display: flex; align-items: center; gap: 10px; }
        .brand .logo { width: 48px; height: 48px; border-radius: 8px; background: rgba(255,255,255,.18); display: flex; align-items: center; justify-content: center; font-size: 11px; flex-shrink: 0; overflow: hidden; }
        .brand .logo img { width: 100%; height: 100%; object-fit: contain; }
        .brand .nama { color: var(--kuning); font-weight: 700; line-height: 1.15; }
        .brand .sekolah { color: #5ec8ff; font-size: 14px; }

        .menu-head { width: 100%; background: none; border: 0; color: #fff; font-weight: 700; text-transform: uppercase; font-size: 13px; letter-spacing: .3px; padding: 11px 16px; display: flex; justify-content: space-between; align-items: center; cursor: pointer; }
        .menu-head .bi-chevron-down { transition: transform .2s; font-size: 12px; }
        .menu-head.collapsed .bi-chevron-down { transform: rotate(-90deg); }
        .menu-item { display: flex; align-items: center; gap: 10px; margin: 2px 10px; padding: 8px 12px; border-radius: 10px; color: #fff; text-decoration: none; font-size: 14px; }
        .menu-item:hover { background: rgba(255,255,255,.12); color: #fff; }
        .menu-item.active { background: rgba(255,198,26,.25); color: var(--kuning); font-weight: 600; }
        .menu-item.soon { opacity: .55; cursor: not-allowed; }
        .menu-item .bi { width: 20px; text-align: center; }
        .btn-keluar { margin: 14px 16px 24px; width: calc(100% - 32px); }

        /* ===== Bagian kanan ===== */
        .content { margin-left: 260px; min-height: 100vh; display: flex; flex-direction: column; }
        .topbar { background: linear-gradient(90deg, var(--ungu), #a63a96); color: #fff; height: 76px; padding: 0 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 6px rgba(0,0,0,.2); }
        .topbar h4 { margin: 0; font-weight: 700; }
        .topbar small { opacity: .9; }
        .userbox { background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.3); border-radius: 10px; padding: 6px 14px; display: flex; align-items: center; gap: 10px; }
        .userbox .bi { font-size: 1.8rem; }
        .userbox .teks { line-height: 1.2; font-size: 14px; }
        main { padding: 20px 24px; flex: 1; }
        .footer-app { text-align: center; font-size: 12px; color: #555; padding: 10px; }

        /* ===== Komponen dashboard ===== */
        .info-tanggal { font-size: 14px; color: #333; }
        .kartu-stat { background: #fff; border: 1px solid var(--garis); border-left: 8px solid var(--c); border-radius: 16px; padding: 14px 18px; position: relative; height: 100%; }
        .kartu-stat .label { font-size: 15px; }
        .kartu-stat .angka { font-size: 2.2rem; font-weight: 800; line-height: 1.15; }
        .kartu-stat .ikon { position: absolute; top: 14px; right: 16px; font-size: 2rem; color: var(--c); }
        .kartu-stat .ket { font-size: 14px; }

        .panel-dash { background: #fff; border: 1px solid var(--garis); border-radius: 16px; overflow: hidden; height: 100%; }
        .panel-dash .judul { padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; font-weight: 600; font-size: 18px; }
        .panel-dash .judul a { font-size: 13px; color: #111; text-decoration: none; font-weight: 500; }
        .tabel-dash { margin: 0; font-size: 14px; }
        .tabel-dash thead th { border-top: 1px solid var(--garis); border-bottom: 1px solid var(--garis); font-weight: 500; background: #fff; }
        .tabel-dash td, .tabel-dash th { padding: 10px 14px; vertical-align: middle; }

        .pill { display: inline-block; padding: 2px 14px; border-radius: 999px; font-size: 13px; }
        .pill-lunas { background: #d6f0e0; color: #1e9e4a; }
        .pill-belum { background: #fdeccf; color: #e0a020; }
        .pill-telat { background: #fbdada; color: #e04848; }
        .pill-biru { background: #d9ebf9; color: #2d8fd5; }
        .pill-abu { background: #e5e5ea; color: #666; }

        .panel-aksi { background: #fff; border: 1px solid var(--garis); border-radius: 16px; padding: 14px 20px 18px; }
        .panel-aksi .judul { font-weight: 600; font-size: 18px; margin-bottom: 10px; }
        .tb { border: 0; border-radius: 8px; padding: 9px 18px; font-weight: 600; color: #fff; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .tb:hover { color: #fff; opacity: .9; }
        .tb-ungu { background: var(--ungu); }
        .tb-biru { background: var(--biru); }
        .tb-oranye { background: var(--oranye); }
        .tb-hijau { background: #b9ebc8; color: #1e9e4a; }
        .tb-hijau:hover { color: #1e9e4a; }
        .tb-gelap { background: var(--ungu-tua); }

        .tombol-menu { display: none; background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.3); color: #fff; border-radius: 8px; padding: 2px 10px; font-size: 1.5rem; margin-right: 12px; }
        .lapisan { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1040; }

        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); transition: transform .25s; z-index: 1050; }
            .sidebar.terbuka { transform: translateX(0); }
            .lapisan.terbuka { display: block; }
            .content { margin-left: 0; }
            .tombol-menu { display: inline-block; }
            .topbar { padding: 0 14px; }
        }
        @media (max-width: 575px) {
            .userbox .teks, .topbar small { display: none; }
        }
    </style>
</head>
<body>

<div class="lapisan" id="lapisan"></div>

<aside class="sidebar" id="sidebar">
    <div class="brand">
        <div class="logo">
            @if ($adaLogo)
                <img src="{{ asset('images/logo.png') }}" alt="Logo">
            @else
                Logo
            @endif
        </div>
        <div>
            <div class="nama">{{ config('koperasi.nama_singkat', 'Koperasi Bangkit') }}</div>
            <div class="sekolah">{{ config('koperasi.sekolah', 'SMKN 1 Rajadesa') }}</div>
        </div>
    </div>

    @foreach ($menu as $grup)
        @continue(($grup['super'] ?? false) && ! $u->isSuperadmin())
        @php
            $grupAktif = collect($grup['item'])->contains(fn ($i) => $i[2] && request()->routeIs($i[2], str_replace('.index', '.*', $i[2])));
        @endphp

        <button type="button" class="menu-head" data-bs-toggle="collapse"
                data-bs-target="#{{ $grup['id'] }}" aria-expanded="true">
            <span>{{ $grup['judul'] }}</span>
            <i class="bi bi-chevron-down"></i>
        </button>

        <div id="{{ $grup['id'] }}" class="collapse show menu-group" data-aktif="{{ $grupAktif ? '1' : '0' }}">
            @foreach ($grup['item'] as $item)
                @continue(($item[3] ?? false) && ! $u->isSuperadmin())
                @if ($item[2])
                    <a class="menu-item {{ request()->routeIs($item[2], str_replace('.index', '.*', $item[2])) ? 'active' : '' }}" href="{{ route($item[2]) }}">
                        <i class="bi {{ $item[1] }}"></i><span>{{ $item[0] }}</span>
                    </a>
                @else
                    <a class="menu-item soon" href="#" onclick="return false;" title="Belum tersedia">
                        <i class="bi {{ $item[1] }}"></i><span>{{ $item[0] }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    @endforeach

    {{-- Pindah tampilan untuk Admin (anggota yang berstatus admin) --}}
    @if ($u->is_admin && $u->role === 'anggota')
        <div class="mt-2 border-top border-light border-opacity-25 pt-2">
            @if ($modeAnggota)
                <a class="menu-item" href="{{ route('admin.dashboard') }}">
                    <i class="bi bi-arrow-left-right"></i><span>Kembali ke Menu Admin</span>
                </a>
            @else
                <a class="menu-item" href="{{ route('anggota.dashboard') }}">
                    <i class="bi bi-arrow-left-right"></i><span>Beralih ke Menu Anggota</span>
                </a>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-outline-light btn-sm btn-keluar">
            <i class="bi bi-box-arrow-right"></i> Keluar
        </button>
    </form>
</aside>

<div class="content">
    <div class="topbar">
        <div class="d-flex align-items-center">
            <button type="button" class="tombol-menu" id="tombolMenu"><i class="bi bi-list"></i></button>
            <div>
                <h4>@yield('title')</h4>
                <small>@yield('subtitle')</small>
            </div>
        </div>
        <div class="userbox">
            <i class="bi bi-person-badge"></i>
            <div class="teks">
                <strong>{{ $u->nama_lengkap }}</strong><br>
                {{ $labelRole }}
            </div>
        </div>
    </div>

    <main>
        @yield('content')
    </main>

    <div class="footer-app">Sistem Manajemen {{ config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa') }} · v1.0 · © {{ date('Y') }}</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Mengingat grup menu mana yang dibuka/ditutup
    document.querySelectorAll('.menu-group').forEach(function (el) {
        var kunci = 'menu_' + el.id;
        var tombol = document.querySelector('[data-bs-target="#' + el.id + '"]');

        try {
            // Grup yang berisi halaman aktif tidak ikut ditutup
            if (localStorage.getItem(kunci) === 'tutup' && el.dataset.aktif !== '1') {
                el.classList.remove('show');
                tombol.classList.add('collapsed');
                tombol.setAttribute('aria-expanded', 'false');
            }
        } catch (e) {}

        el.addEventListener('hide.bs.collapse', function () {
            try { localStorage.setItem(kunci, 'tutup'); } catch (e) {}
        });
        el.addEventListener('show.bs.collapse', function () {
            try { localStorage.setItem(kunci, 'buka'); } catch (e) {}
        });
    });
</script>
<script>
    var sb = document.getElementById('sidebar');
    var lp = document.getElementById('lapisan');
    document.getElementById('tombolMenu').addEventListener('click', function () {
        sb.classList.toggle('terbuka');
        lp.classList.toggle('terbuka');
    });
    lp.addEventListener('click', function () {
        sb.classList.remove('terbuka');
        lp.classList.remove('terbuka');
    });
</script>
</body>
</html>