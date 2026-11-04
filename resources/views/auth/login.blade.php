<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - {{ config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container-fluid">
    <div class="row min-vh-100">

        <div class="col-md-6 d-none d-md-flex flex-column align-items-center justify-content-center" style="background:#ddd;">
            <div class="border border-dark bg-light d-flex align-items-center justify-content-center" style="width:110px;height:110px;">Logo</div>
            <h3 class="mt-3 fw-bold">{{ config('koperasi.nama_singkat', 'Koperasi Bangkit') }}</h3>
            <div>{{ config('koperasi.sekolah', 'SMKN 1 Rajadesa') }}</div>
            <small class="text-muted">Sistem Manajemen Koperasi Simpan Pinjam</small>
        </div>

        <div class="col-md-6 d-flex align-items-center bg-white">
            <div class="w-100 px-4 px-lg-5 py-5">
                <h3 class="fw-bold">Selamat Datang</h3>
                <p class="text-muted">Silakan masuk ke akun Anda</p>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login.proses') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Username</label>
                        <input type="text" name="username" value="{{ old('username') }}"
                               class="form-control" placeholder="Masukkan username..." autofocus>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold small">Password</label>
                        <div class="input-group">
                            <input type="password" name="password" id="password"
                                   class="form-control" placeholder="Masukkan password...">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="tombolLihat">tampilkan</button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-dark w-100 fw-bold py-2">MASUK</button>
                </form>

                <p class="text-center text-muted small mt-4">Lupa password? Hubungi admin koperasi</p>
            </div>
        </div>

    </div>
</div>

<script>
    document.getElementById('tombolLihat').addEventListener('click', function () {
        var kolom = document.getElementById('password');
        var tersembunyi = kolom.type === 'password';
        kolom.type = tersembunyi ? 'text' : 'password';
        this.textContent = tersembunyi ? 'sembunyikan' : 'tampilkan';
    });
</script>
</body>
</html>