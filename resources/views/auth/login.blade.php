@extends('layouts.auth')

@section('judul', 'Login')

@section('isi')
    <h1>Selamat Datang</h1>
    <p class="sapa">Silakan masuk ke akun Anda untuk melanjutkan</p>

    @if ($errors->any())
        <div class="alert alert-danger alert-auth py-2">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.proses') }}" data-kunci>
        @csrf
        <div class="mb-3">
            <label class="lbl" for="username">Username</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}"
                   class="input-auth" autocomplete="username" autofocus required>
        </div>
        <div class="mb-4">
            <label class="lbl" for="password">Password</label>
            <div class="grup-sandi">
                <input type="password" id="password" name="password" class="input-auth" autocomplete="current-password" required>
                <button type="button" class="mata" id="tombolLihat" aria-label="Tampilkan password">
                    <i class="bi bi-eye" id="ikonMata"></i>
                </button>
            </div>
        </div>
        <div>
            <button type="submit" class="tombol-auth">Masuk</button>
        </div>
    </form>

    <p class="text-center text-muted small mt-4 mb-2">Lupa password? Hubungi admin koperasi</p>
@endsection

@push('gaya')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
@endpush

@push('skrip')
<script>
    document.getElementById('tombolLihat').addEventListener('click', function () {
        var kolom = document.getElementById('password');
        var tersembunyi = kolom.type === 'password';
        kolom.type = tersembunyi ? 'text' : 'password';
        document.getElementById('ikonMata').className = tersembunyi ? 'bi bi-eye-slash' : 'bi bi-eye';
        this.setAttribute('aria-label', tersembunyi ? 'Sembunyikan password' : 'Tampilkan password');
    });
</script>
@endpush