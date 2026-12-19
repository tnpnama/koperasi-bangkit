@extends('layouts.auth')

@section('judul', 'Verifikasi Login')

@section('isi')
    <h1>Verifikasi Login</h1>
    <p class="sapa">Kami mengirim kode 6 angka ke email <strong>{{ $emailTersamar }}</strong>. Masukkan kode itu di bawah. Kode berlaku {{ \App\Support\Verifikasi::MASA_KODE_MENIT }} menit.</p>

    @if (session('info')) <div class="alert alert-success alert-auth py-2">{{ session('info') }}</div> @endif
    @if ($errors->any()) <div class="alert alert-danger alert-auth py-2">{{ $errors->first() }}</div> @endif

    <form method="POST" action="{{ route('verifikasi.periksa') }}" data-kunci>
        @csrf
        <div class="mb-3">
            <label class="lbl" for="kode">Kode verifikasi</label>
            <input type="text" id="kode" name="kode" class="input-auth text-center"
                   inputmode="numeric" autocomplete="one-time-code" maxlength="10"
                   placeholder="______" autofocus required style="letter-spacing:8px;font-size:1.4rem">
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="ingat" value="1" id="ingat">
            <label class="form-check-label small" for="ingat">
                Ingat perangkat ini selama {{ \App\Support\Verifikasi::MASA_PERANGKAT_HARI }} hari
                <span class="text-muted d-block">Pilih ini hanya di ponsel atau komputer pribadi Anda.</span>
            </label>
        </div>
        <div>
            <button type="submit" class="tombol-auth">Verifikasi</button>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mt-4">
        <form method="POST" action="{{ route('verifikasi.kirim-ulang') }}">
            @csrf
            <button type="submit" class="btn btn-link p-0" id="tombolUlang" data-tunggu="{{ $tunggu }}">Kirim ulang kode</button>
        </form>
        <a href="{{ route('verifikasi.batal') }}" class="small text-muted">Kembali ke halaman masuk</a>
    </div>

    <p class="text-muted small mt-4 mb-2">Email tidak masuk? Periksa folder Spam. Kalau emailnya sudah tidak bisa dipakai, hubungi pengurus koperasi untuk menggantinya.</p>
@endsection

@push('skrip')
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
@endpush