<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Login - {{ config('koperasi.nama_singkat', 'Koperasi Bangkit') }}</title>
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
                <h3 class="fw-bold">Verifikasi Login</h3>
                <p class="text-muted">Kami mengirim kode 6 angka ke email <strong>{{ $emailTersamar }}</strong>. Masukkan kode itu di bawah. Kode berlaku {{ \App\Support\Verifikasi::MASA_KODE_MENIT }} menit.</p>

                @if (session('info')) <div class="alert alert-success py-2">{{ session('info') }}</div> @endif
                @if ($errors->any()) <div class="alert alert-danger py-2">{{ $errors->first() }}</div> @endif

                <form method="POST" action="{{ route('verifikasi.periksa') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-bold small" for="kode">Kode verifikasi</label>
                        <input type="text" id="kode" name="kode" class="form-control form-control-lg text-center"
                               inputmode="numeric" autocomplete="one-time-code" maxlength="10"
                               placeholder="______" autofocus style="letter-spacing:6px">
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="ingat" value="1" id="ingat">
                        <label class="form-check-label small" for="ingat">
                            Ingat perangkat ini selama {{ \App\Support\Verifikasi::MASA_PERANGKAT_HARI }} hari
                            <span class="text-muted d-block">Pilih ini hanya di ponsel atau komputer pribadi Anda.</span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-dark w-100 fw-bold py-2">VERIFIKASI</button>
                </form>

                <div class="d-flex justify-content-between align-items-center mt-3">
                    <form method="POST" action="{{ route('verifikasi.kirim-ulang') }}">
                        @csrf
                        <button type="submit" class="btn btn-link p-0" id="tombolUlang" data-tunggu="{{ $tunggu }}">Kirim ulang kode</button>
                    </form>
                    <a href="{{ route('verifikasi.batal') }}" class="small text-muted">Kembali ke halaman masuk</a>
                </div>

                <p class="text-muted small mt-4 mb-0">Email tidak masuk? Periksa folder Spam. Kalau emailnya sudah tidak bisa dipakai, hubungi pengurus koperasi untuk menggantinya.</p>
            </div>
        </div>

    </div>
</div>

<script>
    // Tombol kirim ulang menunggu sampai jeda selesai
    (function () {
        var tombol = document.getElementById('tombolUlang');
        var sisa = parseInt(tombol.dataset.tunggu, 10) || 0;
        if (sisa <= 0) return;
        tombol.disabled = true;
        var awal = 'Kirim ulang kode';
        var jam = setInterval(function () {
            sisa--;
            if (sisa <= 0) { clearInterval(jam); tombol.disabled = false; tombol.textContent = awal; }
            else { tombol.textContent = awal + ' (' + sisa + ')'; }
        }, 1000);
        tombol.textContent = awal + ' (' + sisa + ')';
    })();
</script>
</body>
</html>