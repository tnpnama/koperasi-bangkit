@extends('layouts.app')

@section('title', 'Profil')
@section('subtitle', 'Data pribadi dan password Anda')

@section('content')
@php
    $peran = $u->is_admin ? 'Admin' : 'Anggota';
    $baris = [
        ['Nama lengkap', $u->nama_lengkap],
        ['Username', $u->username],
        ['NIP', $u->nip ?: '-'],
        ['No. HP', $u->no_hp],
        ['Email', $u->email ?: 'Belum diisi'],
        ['Jabatan', $u->jabatan],
        ['Peran', $peran],
        ['Status akun', $u->status === 'aktif' ? 'Aktif' : 'Nonaktif'],
        ['Terdaftar sejak', $u->created_at ? $u->created_at->format('d/m/Y') : '-'],
    ];
@endphp
<style>
    .info-baris { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid #eee; font-size: 14px; }
    .info-baris:last-of-type { border-bottom: 0; }
    .info-baris span:first-child { color: #666; }
    .info-baris span:last-child { font-weight: 600; text-align: right; }
</style>

@if (session('sukses')) <div class="alert alert-success">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

<div class="row g-3">
    <div class="col-lg-6">
        <div class="panel-aksi h-100">
            <div class="judul">Data Pribadi</div>
            @foreach ($baris as [$label, $isi])
                <div class="info-baris"><span>{{ $label }}</span><span>{{ $isi }}</span></div>
            @endforeach
            <div class="form-text mt-3">
                Data ini hanya bisa dilihat. Untuk mengubah No. HP, email, atau data lain, hubungi Admin koperasi.
            </div>
            <div class="form-text mt-2">
                @if ($u->punyaEmail())
                    <i class="bi bi-shield-check"></i> Saat masuk dari perangkat baru, kode verifikasi dikirim ke email di atas.
                @else
                    <i class="bi bi-shield-exclamation"></i> Email belum diisi, jadi akun ini masuk tanpa kode verifikasi. Minta Admin mengisinya.
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-aksi h-100">
            <div class="judul">Ganti Password</div>

            @if ($errors->any())
                <div class="alert alert-danger py-2">
                    <strong>Password belum diganti.</strong>
                    <ul class="mb-0">
                        @foreach ($errors->all() as $pesan) <li>{{ $pesan }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('anggota.profil.password') }}" autocomplete="off">
                @csrf
                @method('PUT')

                @foreach ([['password_lama', 'Password lama'], ['password_baru', 'Password baru (minimal 6 karakter)'], ['password_baru_confirmation', 'Ulangi password baru']] as [$nama, $label])
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="{{ $nama }}">{{ $label }}</label>
                        <div class="input-group">
                            <input type="password" id="{{ $nama }}" name="{{ $nama }}" class="form-control" required>
                            <button type="button" class="btn btn-outline-secondary" data-lihat="{{ $nama }}" title="Lihat / sembunyikan">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                @endforeach

                <button type="submit" class="tb tb-ungu"><i class="bi bi-key"></i> Simpan Password Baru</button>
            </form>

            <div class="form-text mt-3">
                Admin koperasi bisa melihat password Anda. Kalau suatu saat lupa, tanyakan saja ke Admin.
            </div>
        </div>
    </div>
</div>

<script>
    // Tombol mata: lihat atau sembunyikan isi kotak password
    document.querySelectorAll('[data-lihat]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var kotak = document.getElementById(tombol.dataset.lihat);
            var tampak = kotak.type === 'text';
            kotak.type = tampak ? 'password' : 'text';
            tombol.querySelector('i').className = tampak ? 'bi bi-eye' : 'bi bi-eye-slash';
        });
    });
</script>
@endsection