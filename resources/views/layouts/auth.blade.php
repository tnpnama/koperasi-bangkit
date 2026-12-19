<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') - {{ config('koperasi.nama_singkat', 'Koperasi Bangkit') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/tema.css') }}" rel="stylesheet">
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background: var(--latar-kanan); color: #111; }

        /* ---------- Panel kiri (branding) ---------- */
        .panel-brand {
            position: relative; overflow: hidden; color: #fff;
            background: linear-gradient(180deg, var(--ungu) 0%, var(--ungu-tua) 45%, var(--nila) 100%);
        }
        .panel-brand .bulatan { position: absolute; border-radius: 50%; background: rgba(110, 60, 150, .55); }
        .panel-brand .b1 { width: 370px; height: 370px; top: -170px; left: -130px; }
        .panel-brand .b2 { width: 360px; height: 360px; top: -230px; right: -170px; }
        .panel-brand .b3 { width: 300px; height: 300px; bottom: -190px; left: -130px; }
        .panel-brand .b4 { width: 340px; height: 340px; bottom: -150px; right: -110px; }
        .panel-brand .isi { position: relative; z-index: 1; text-align: center; padding: 0 32px; }
        .kotak-logo {
            width: 152px; height: 166px; margin: 0 auto 8px; border-radius: 14px;
            background: rgba(255, 255, 255, .22); border: 1.5px solid rgba(255, 255, 255, .4);
            display: flex; align-items: center; justify-content: center;
            backdrop-filter: blur(4px);
        }
        .kotak-logo img { width: 100px; height: auto; }
        .brand-nama { color: var(--kuning); font-weight: 800; font-size: clamp(2rem, 3.2vw, 2.9rem); line-height: 1.1; margin: 0; letter-spacing: -.5px; }
        .brand-sekolah {
            font-weight: 800; font-size: clamp(1.5rem, 2.4vw, 2.1rem); line-height: 1.2; margin: 2px 0 8px;
            background: linear-gradient(90deg, #3d8fd6, #5b6fd6); -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .brand-sub { font-size: 1.05rem; line-height: 1.3; margin: 0; opacity: .95; }

        /* ---------- Panel kanan (form) ---------- */
        .panel-form { background: var(--latar-kanan); display: flex; align-items: center; justify-content: center; }
        .kotak-form { width: 100%; max-width: 560px; padding: 40px 28px; }
        .kotak-form h1 { font-size: 2rem; font-weight: 700; margin: 0 0 6px; }
        .kotak-form .sapa { font-size: .95rem; margin-bottom: 32px; color: #222; }
        .kotak-form label.lbl { font-size: 1.05rem; font-weight: 500; margin-bottom: 6px; display: block; }
        .input-auth {
            height: 56px; border: 1.5px solid #cfcde0; border-radius: 14px; background: #fff;
            padding: 0 18px; font-size: 1rem; width: 100%;
            transition: border-color .15s, box-shadow .15s;
        }
        .input-auth:hover { border-color: #a9a5c4; }
        .input-auth:focus { outline: none; border-color: var(--tombol); box-shadow: 0 0 0 4px rgba(106, 79, 163, .18); }
        .grup-sandi { position: relative; }
        .grup-sandi .input-auth { padding-right: 56px; }
        .grup-sandi .mata {
            position: absolute; top: 50%; right: 8px; transform: translateY(-50%);
            border: 0; background: none; width: 42px; height: 42px; border-radius: 10px; color: #555; cursor: pointer;
        }
        .grup-sandi .mata:hover { background: #eee; }
        .tombol-auth {
            display: block; width: 100%; height: 56px; border-radius: 14px; border: 0;
            background: var(--tombol); color: #fff; font-weight: 700; font-size: 1.1rem; cursor: pointer;
            box-shadow: 0 6px 16px rgba(106, 79, 163, .3);
            transition: background .15s, transform .05s;
        }
        .tombol-auth:hover { background: var(--tombol-hover); }
        .tombol-auth:active { transform: translateY(1px); }
        .tombol-auth:disabled { opacity: .7; cursor: wait; }
        .kotak-form .btn-link { color: var(--tombol); font-weight: 600; text-decoration: none; }
        .kotak-form .btn-link:hover { text-decoration: underline; }
        .tombol-auth:focus-visible { outline: 3px solid rgba(106, 79, 163, .4); outline-offset: 2px; }
        .alert-auth { border-radius: 12px; font-size: .92rem; }
        .kaki-form { text-align: center; font-size: .85rem; color: #444; margin-top: 12px; }

        @media (max-width: 767.98px) {
            .panel-form { min-height: 100vh; }
            .kotak-form { padding: 32px 20px; }
            .logo-mobile { display: block; text-align: center; margin-bottom: 20px; }
            .logo-mobile img { width: 64px; }
        }
        @media (min-width: 768px) { .logo-mobile { display: none; } }
    </style>
    @stack('gaya')
</head>
<body>
<div class="container-fluid p-0">
    <div class="row g-0 min-vh-100">

        <div class="col-md-6 d-none d-md-flex align-items-center justify-content-center panel-brand">
            <span class="bulatan b1"></span><span class="bulatan b2"></span>
            <span class="bulatan b3"></span><span class="bulatan b4"></span>
            <div class="isi">
                <div class="kotak-logo">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo {{ config('koperasi.sekolah', 'SMKN 1 Rajadesa') }}">
                </div>
                <h2 class="brand-nama">{{ config('koperasi.nama_singkat', 'Koperasi Bangkit') }}</h2>
                <div class="brand-sekolah">{{ config('koperasi.sekolah', 'SMKN 1 Rajadesa') }}</div>
                <p class="brand-sub">Sistem Manajemen Koperasi Simpan Pinjam<br>{{ config('koperasi.sekolah', 'SMKN 1 Rajadesa') }}</p>
            </div>
        </div>

        <div class="col-md-6 panel-form">
            <div class="kotak-form">
                <div class="logo-mobile"><img src="{{ asset('images/logo.png') }}" alt="Logo"></div>
                @yield('isi')
                @php
                    $tahunMulai = now()->month >= 7 ? now()->year : now()->year - 1;
                @endphp
                <div class="kaki-form">{{ config('koperasi.sekolah', 'SMKN 1 Rajadesa') }} · Tahun Ajaran {{ $tahunMulai }}/{{ $tahunMulai + 1 }}</div>
            </div>
        </div>

    </div>
</div>
<script>
    // Form yang punya atribut data-kunci: tombolnya dikunci setelah diklik, supaya tidak terkirim dua kali
    document.querySelectorAll('form[data-kunci]').forEach(function (f) {
        var t = f.querySelector('.tombol-auth');
        if (!t) return;
        t.dataset.teks = t.textContent;
        f.addEventListener('submit', function () {
            t.disabled = true;
            t.textContent = 'Memproses...';
        });
    });
    // Kalau pengguna menekan tombol Kembali di browser, tombol dikembalikan seperti semula
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        document.querySelectorAll('form[data-kunci] .tombol-auth').forEach(function (t) {
            t.disabled = false;
            t.textContent = t.dataset.teks;
        });
    });
</script>
@stack('skrip')
</body>
</html>