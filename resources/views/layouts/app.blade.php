@php
    $u = auth()->user();
    $labelRole = $u->labelPeran();

    // Halaman bersama (Profil) tidak punya awalan admin/anggota, jadi menunya mengikuti area terakhir yang dibuka.
    // Admin yang belum pernah membuka area mana pun memakai menu Admin. Anggota biasa selalu menu Anggota.
    $modeProfil = $u->isAdmin() ? session('mode_menu', 'admin') : 'anggota';
    $modeAnggota = request()->routeIs('anggota.*')
        || (request()->routeIs('profil.*') && $u->role === 'anggota' && $modeProfil === 'anggota');
    $adaLogo = file_exists(public_path('images/logo.png'));

    // Format item: [nama menu, ikon, nama rute (null = belum tersedia), khusus superadmin?]
    $menuAdmin = [
        ['id' => 'g-koperasi', 'judul' => 'Manajemen Koperasi', 'item' => [
            ['Dashboard', 'bi-house-door-fill', 'admin.dashboard'],
        ]],
        ['id' => 'g-anggota', 'judul' => 'Manajemen Anggota', 'item' => [
            ['Kelola Data Anggota', 'bi-people', 'admin.anggota.index'],
            ['Perubahan Data', 'bi-pencil-square', 'admin.permintaan.index'],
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
            ['Profil', 'bi-person-circle', 'profil.index'],
        ]],
    ];

    $menu = $modeAnggota ? $menuAnggota : $menuAdmin;

    // Angka kecil di samping menu (dihitung di AppServiceProvider)
    $perluReview = $perluReview ?? 0;
    $perluSetuju = $perluSetuju ?? 0;
    $perluData = $perluData ?? 0;
    $badgeMenu = [
        'admin.pengajuan.index'   => $perluReview,
        'admin.persetujuan.index' => $perluSetuju,
        'admin.permintaan.index'  => $perluData,
    ];
    $totalNotif = $perluReview + $perluSetuju + $perluData;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/tema.css') }}" rel="stylesheet">
    <style>
        :root { --lebar-sb: 260px; }
        body { background: #f7f7fb; }

        /* ===== Sidebar =====
           Tiga bagian: header (tetap) - daftar menu (satu-satunya yang di-scroll) - footer profil + keluar (tetap) */
        .sidebar { width: var(--lebar-sb); background: var(--nila); color: #fff; height: 100vh; position: fixed; top: 0; left: 0; display: flex; flex-direction: column; transition: width .22s ease; z-index: 1030; }
        .brand { flex: none; overflow: hidden; background: var(--ungu); height: 76px; padding: 0 16px; display: flex; align-items: center; gap: 10px; }

        /* Area menu: scrollbar tipis, baru terlihat saat kursor di atas sidebar.
           Bayangan di tepi atas/bawah muncul hanya jika masih ada menu yang tersembunyi. */
        .menu-scroll {
            flex: 1 1 auto; min-height: 0; overflow-y: auto; overflow-x: hidden; overscroll-behavior: contain; padding: 6px 0;
            scrollbar-width: thin; scrollbar-color: transparent transparent;
            background-color: var(--nila);
            background-image:
                linear-gradient(var(--nila) 30%, rgba(47,49,137,0)),
                linear-gradient(rgba(47,49,137,0), var(--nila) 70%),
                radial-gradient(farthest-side at 50% 0, rgba(0,0,0,.4), rgba(0,0,0,0)),
                radial-gradient(farthest-side at 50% 100%, rgba(0,0,0,.4), rgba(0,0,0,0));
            background-position: center top, center bottom, center top, center bottom;
            background-repeat: no-repeat;
            background-size: 100% 40px, 100% 40px, 100% 14px, 100% 14px;
            background-attachment: local, local, scroll, scroll;
        }
        .sidebar:hover .menu-scroll { scrollbar-color: rgba(255,255,255,.35) transparent; }
        @supports not (scrollbar-color: auto) {
            .menu-scroll::-webkit-scrollbar { width: 6px; }
            .menu-scroll::-webkit-scrollbar-thumb { background: transparent; border-radius: 3px; }
            .sidebar:hover .menu-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,.35); }
        }

        .sb-foot { flex: none; padding: 12px; border-top: 1px solid rgba(255,255,255,.15); background: rgba(0,0,0,.14); }
        .profil-sb { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
        a.profil-sb { color: #fff; text-decoration: none; border-radius: 10px; padding: 6px; margin: -6px -6px 4px; }
        a.profil-sb:hover, a.profil-sb.aktif { background: rgba(255,255,255,.12); color: #fff; }
        a.profil-sb:focus-visible { outline: 2px solid var(--kuning); outline-offset: 2px; }
        .avatar-inisial { border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 700; letter-spacing: .5px; flex: none; border: 2px solid rgba(255,255,255,.35); user-select: none; }
        .profil-sb .teks { min-width: 0; line-height: 1.25; font-size: 14px; }
        .profil-sb .teks strong { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .profil-sb .teks span { font-size: 12px; opacity: .8; }
        .brand .logo { width: 48px; height: 48px; border-radius: 8px; background: rgba(255,255,255,.18); display: flex; align-items: center; justify-content: center; font-size: 11px; flex-shrink: 0; overflow: hidden; }
        .brand .logo img { width: 100%; height: 100%; object-fit: contain; }
        .brand .nama { color: var(--kuning); font-weight: 700; line-height: 1.15; }
        .brand .sekolah { color: #5ec8ff; font-size: 14px; }

        .menu-label { color: rgba(255,255,255,.55); font-weight: 600; text-transform: uppercase; font-size: 11px; letter-spacing: .9px; padding: 16px 20px 6px; white-space: nowrap; }
        .menu-item { position: relative; display: flex; align-items: center; gap: 10px; margin: 2px 10px; padding: 8px 12px; border-radius: 10px; color: #fff; text-decoration: none; font-size: 14px; }
        .menu-item:hover { background: rgba(255,255,255,.12); color: #fff; }
        .menu-item.active { background: rgba(255,198,26,.25); color: var(--kuning); font-weight: 600; }
        .menu-item.active::before { content: ''; position: absolute; left: -10px; top: 7px; bottom: 7px; width: 4px; border-radius: 0 4px 4px 0; background: var(--kuning); }
        .menu-item:focus-visible, .btn-keluar:focus-visible, .tombol-menu:focus-visible, .tombol-notif:focus-visible { outline: 2px solid var(--kuning); outline-offset: 2px; }
        .badge-menu { margin-left: auto; font-style: normal; font-weight: 700; font-size: 11px; line-height: 1; min-width: 20px; padding: 4px 6px; border-radius: 999px; background: #e04848; color: #fff; text-align: center; }
        .menu-item.soon { opacity: .55; cursor: not-allowed; }
        .menu-item .bi { width: 20px; text-align: center; flex: none; }
        .menu-item span { white-space: nowrap; }
        .btn-keluar { width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; white-space: nowrap; }

        /* ===== Bagian kanan ===== */
        .content { margin-left: var(--lebar-sb); min-height: 100vh; display: flex; flex-direction: column; transition: margin-left .22s ease; }
        .topbar { position: sticky; top: 0; z-index: 1020; background: linear-gradient(90deg, var(--ungu), var(--ungu-terang)); color: #fff; height: 76px; padding: 0 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 6px rgba(0,0,0,.2); }
        .tombol-notif { position: relative; background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.3); color: #fff; border-radius: 8px; width: 42px; height: 42px; font-size: 1.2rem; display: flex; align-items: center; justify-content: center; }
        .tombol-notif:hover, .tombol-notif.show { background: rgba(255,255,255,.28); color: #fff; }
        .tombol-notif .angka { position: absolute; top: -6px; right: -6px; min-width: 20px; padding: 3px 5px; border-radius: 999px; background: #e04848; color: #fff; font-size: 11px; font-weight: 700; line-height: 1; border: 2px solid var(--ungu); }
        .dd-notif { min-width: 280px; border-radius: 12px; padding: 6px; font-size: 14px; }
        .dd-notif .dropdown-header { font-weight: 600; color: #111; font-size: 14px; }
        .dd-notif .dropdown-item { border-radius: 8px; display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 8px 10px; }
        .dd-notif .dropdown-item b { background: #e04848; color: #fff; border-radius: 999px; font-size: 12px; padding: 2px 8px; }
        .dd-notif .kosong { padding: 10px; color: #666; }
        .topbar h4 { margin: 0; font-weight: 700; }
        .topbar small { opacity: .9; }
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

        .tombol-menu { background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.3); color: #fff; border-radius: 8px; padding: 2px 10px; font-size: 1.5rem; margin-right: 14px; line-height: 1.3; }
        .tombol-menu:hover { background: rgba(255,255,255,.28); }
        .lapisan { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1040; }

        /* ===== Desktop: sidebar menciut jadi ikon saja ===== */
        @media (min-width: 992px) {
            html.sb-mini { --lebar-sb: 72px; }
            html.sb-mini .brand { padding: 0; justify-content: center; }
            html.sb-mini .brand .teks-brand,
            html.sb-mini .menu-label,
            html.sb-mini .menu-item span,
            html.sb-mini .profil-sb .teks,
            html.sb-mini .btn-keluar span { display: none; }
            /* antar grup diberi garis pemisah tipis */
            html.sb-mini .menu-group + .menu-group::before { content: ''; display: block; height: 1px; margin: 8px 16px; background: rgba(255,255,255,.2); }
            html.sb-mini .menu-item.active::before { left: -12px; }
            html.sb-mini .badge-menu { position: absolute; top: 3px; right: 6px; margin: 0; min-width: 16px; padding: 3px 4px; font-size: 10px; }
            html.sb-mini .menu-item { justify-content: center; margin: 2px 12px; padding: 10px 0; }
            html.sb-mini .menu-item .bi { font-size: 1.15rem; width: auto; }
            html.sb-mini .sb-foot { padding: 12px 10px; }
            html.sb-mini .profil-sb { justify-content: center; }
            /* Avatar ikut mengecil agar sejajar dengan ikon menu */
            html.sb-mini a.profil-sb { padding: 4px; margin: -4px -4px 6px; }
            html.sb-mini .profil-sb .avatar-inisial { width: 32px !important; height: 32px !important; font-size: 12px !important; border-width: 1px; }
        }

        /* ===== HP / tablet: sidebar jadi panel geser ===== */
        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); transition: transform .25s; z-index: 1050; }
            .sidebar.terbuka { transform: translateX(0); }
            .lapisan.terbuka { display: block; }
            .content { margin-left: 0; }
            .topbar { padding: 0 14px; }
        }
        @media (max-width: 575px) {
            .topbar small { display: none; }
        }

        .tabel-scroll { max-height: calc(100vh - 340px); min-height: 260px; overflow: auto; }
        .tabel-scroll thead th { position: sticky; top: 0; z-index: 2; background: #fff; box-shadow: 0 1px 0 #dee2e6; }
    </style>
    <script>
        // Pasang status sidebar (ikon saja / penuh) sebelum halaman digambar, supaya tidak berkedip
        try { if (localStorage.getItem('sidebar_mini') === '1') document.documentElement.classList.add('sb-mini'); } catch (e) {}
    </script>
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
        <div class="teks-brand">
            <div class="nama">{{ config('koperasi.nama_singkat', 'Koperasi Bangkit') }}</div>
            <div class="sekolah">{{ config('koperasi.sekolah', 'SMKN 1 Rajadesa') }}</div>
        </div>
    </div>

    <nav class="menu-scroll" id="menuScroll">
    @foreach ($menu as $grup)
        @continue(($grup['super'] ?? false) && ! $u->isSuperadmin())

        <div class="menu-group" id="{{ $grup['id'] }}">
            <div class="menu-label">{{ $grup['judul'] }}</div>
            @foreach ($grup['item'] as $item)
                @continue($item[2] === 'admin.persetujuan.index' && ! $u->isSuperadmin())
                @continue(($item[3] ?? false) && ! $u->isSuperadmin())
                @if ($item[2])
                    <a class="menu-item {{ request()->routeIs($item[2], str_replace('.index', '.*', $item[2])) ? 'active' : '' }}" href="{{ route($item[2]) }}" data-label="{{ $item[0] }}">
                        <i class="bi {{ $item[1] }}"></i><span>{{ $item[0] }}</span>
                        @if (($badgeMenu[$item[2]] ?? 0) > 0)
                            <em class="badge-menu">{{ $badgeMenu[$item[2]] }}</em>
                        @endif
                    </a>
                @else
                    <a class="menu-item soon" href="#" onclick="return false;" data-label="{{ $item[0] }} (belum tersedia)">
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
                <a class="menu-item" href="{{ route('admin.dashboard') }}" data-label="Kembali ke Menu Admin">
                    <i class="bi bi-arrow-left-right"></i><span>Kembali ke Menu Admin</span>
                </a>
            @else
                <a class="menu-item" href="{{ route('anggota.dashboard') }}" data-label="Beralih ke Menu Anggota">
                    <i class="bi bi-arrow-left-right"></i><span>Beralih ke Menu Anggota</span>
                </a>
            @endif
        </div>
    @endif
    </nav>

    {{-- Footer tetap: profil + tombol keluar tidak ikut ter-scroll --}}
    <div class="sb-foot">
        <a href="{{ route('profil.index') }}" class="profil-sb {{ request()->routeIs('profil.*') ? 'aktif' : '' }}" data-label="Profil saya · {{ $u->nama_lengkap }}">
            <x-avatar :user="$u" :ukuran="40" />
            <div class="teks">
                <strong>{{ $u->nama_lengkap }}</strong>
                <span>{{ $labelRole }}</span>
            </div>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-light btn-sm btn-keluar" data-label="Keluar">
                <i class="bi bi-box-arrow-right"></i> <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>

<div class="content">
    <div class="topbar">
        <div class="d-flex align-items-center">
            <button type="button" class="tombol-menu" id="tombolMenu" aria-label="Sembunyikan / tampilkan menu" title="Sembunyikan / tampilkan menu"><i class="bi bi-list"></i></button>
            <div>
                <h4>@yield('title')</h4>
                <small>@yield('subtitle')</small>
            </div>
        </div>

        @unless ($modeAnggota)
            <div class="dropdown">
                <button type="button" class="tombol-notif" data-bs-toggle="dropdown" data-bs-offset="0,10" aria-expanded="false" aria-label="Pemberitahuan">
                    <i class="bi bi-bell"></i>
                    @if ($totalNotif > 0)<span class="angka">{{ $totalNotif }}</span>@endif
                </button>
                <div class="dropdown-menu dropdown-menu-end dd-notif shadow">
                    <h6 class="dropdown-header">Perlu tindakan</h6>
                    @if ($totalNotif === 0)
                        <div class="kosong">Tidak ada yang menunggu. Semua sudah beres.</div>
                    @endif
                    @if ($perluReview > 0)
                        <a class="dropdown-item" href="{{ route('admin.pengajuan.index') }}">
                            <span>Pengajuan pinjaman perlu ditinjau</span><b>{{ $perluReview }}</b>
                        </a>
                    @endif
                    @if ($perluSetuju > 0)
                        <a class="dropdown-item" href="{{ route('admin.persetujuan.index') }}">
                            <span>Antrean menunggu persetujuan</span><b>{{ $perluSetuju }}</b>
                        </a>
                    @endif
                    @if ($perluData > 0)
                        <a class="dropdown-item" href="{{ route('admin.permintaan.index') }}">
                            <span>Permintaan perubahan data akun</span><b>{{ $perluData }}</b>
                        </a>
                    @endif
                </div>
            </div>
        @endunless
    </div>

    <main>
        @yield('content')
    </main>

    <div class="footer-app">Sistem Manajemen {{ config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa') }} · v1.0 · © {{ date('Y') }}</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    var sb = document.getElementById('sidebar');
    var lp = document.getElementById('lapisan');
    var html = document.documentElement;
    var layarLebar = window.matchMedia('(min-width: 992px)');

    // Tooltip nama menu: hanya aktif saat sidebar menciut jadi ikon
    var tips = [];
    document.querySelectorAll('.sidebar [data-label]').forEach(function (el) {
        tips.push(new bootstrap.Tooltip(el, { title: el.dataset.label, placement: 'right', trigger: 'hover', container: 'body' }));
    });
    function aturTooltip() {
        var mini = layarLebar.matches && html.classList.contains('sb-mini');
        tips.forEach(function (t) { mini ? t.enable() : t.disable(); });
    }
    aturTooltip();
    layarLebar.addEventListener('change', aturTooltip);

    // Tombol hamburger: di desktop menciutkan sidebar, di HP membuka panel geser
    document.getElementById('tombolMenu').addEventListener('click', function () {
        if (layarLebar.matches) {
            var mini = html.classList.toggle('sb-mini');
            try { localStorage.setItem('sidebar_mini', mini ? '1' : '0'); } catch (e) {}
            aturTooltip();
        } else {
            sb.classList.toggle('terbuka');
            lp.classList.toggle('terbuka');
        }
    });
    lp.addEventListener('click', function () {
        sb.classList.remove('terbuka');
        lp.classList.remove('terbuka');
    });

    // Pastikan menu yang sedang aktif terlihat di area scroll sidebar
    var aktif = document.querySelector('.menu-item.active');
    if (aktif) aktif.scrollIntoView({ block: 'nearest' });
</script>
</body>
</html>