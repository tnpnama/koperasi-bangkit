@extends('layouts.app')

@section('title', 'Detail Anggota')
@section('subtitle', $anggota->nama_lengkap)

@section('content')
<style>
    .pill-abu { background: #e5e5ea; color: #666; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="mb-3">
    <a href="{{ route('admin.anggota.index') }}" class="text-decoration-none">← Kembali ke Daftar Anggota</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="panel-dash">
            <div class="judul">
                <span>Informasi Akun</span>
                <span class="pill {{ $anggota->status === 'aktif' ? 'pill-lunas' : 'pill-abu' }}">
                    {{ $anggota->status === 'aktif' ? 'Aktif' : 'Tidak Aktif' }}
                </span>
            </div>
            <table class="table tabel-dash mb-0">
                <tr><th style="width:35%">Nama Lengkap</th><td>{{ $anggota->nama_lengkap }}</td></tr>
                <tr><th>Username</th><td>{{ $anggota->username }}</td></tr>
                <tr><th>NIP</th><td>{{ $anggota->nip ?: '-' }}</td></tr>
                <tr><th>No. HP (WA)</th><td>{{ $anggota->no_hp }}</td></tr>
                <tr><th>Email</th><td>{{ $anggota->email ?: '-' }}</td></tr>
                <tr>
                    <th>Verifikasi Login</th>
                    <td>
                        @if ($anggota->punyaEmail())
                            <span class="pill pill-lunas">Aktif</span>
                            <span class="text-muted small">kode dikirim ke email saat masuk</span>
                        @else
                            <span class="pill pill-abu">Belum aktif</span>
                            <span class="text-muted small">isi email di Edit Data</span>
                        @endif
                    </td>
                </tr>
                <tr><th>Jabatan</th><td>{{ $anggota->jabatan }}</td></tr>
                <tr><th>Hak Akses</th><td>{{ $anggota->is_admin ? 'Admin (pengurus)' : 'Anggota' }}</td></tr>
                <tr>
                    <th>Password</th>
                    <td>
                        <span id="teksPw" data-pw="{{ $passwordAsli ?? '-' }}">••••••••</span>
                        <button type="button" id="tombolPw" class="btn btn-outline-dark btn-sm ms-2 py-0">Tampilkan</button>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel-dash">
            <div class="judul"><span>Tindakan</span></div>
            <div class="px-3 pb-2 d-grid gap-2">
                <a href="{{ route('admin.anggota.edit', $anggota) }}" class="tb tb-biru justify-content-center">
                    <i class="bi bi-pencil-square"></i> Edit Data
                </a>

                <form method="POST" action="{{ route('admin.anggota.reset', $anggota) }}"
                      onsubmit="return confirm('Reset password menjadi sama dengan No. HP?')">
                    @csrf
                    <button type="submit" class="tb tb-oranye w-100 justify-content-center">
                        <i class="bi bi-key"></i> Reset Password
                    </button>
                </form>

                @if ($anggota->id !== auth()->id())
                    @if ($anggota->status === 'aktif')
                        <button type="button" class="tb tb-gelap w-100 justify-content-center"
                                data-bs-toggle="modal" data-bs-target="#modalNonaktif"
                                data-url="{{ route('admin.anggota.nonaktif', $anggota) }}"
                                data-nama="{{ $anggota->nama_lengkap }}">
                            <i class="bi bi-person-x"></i> Nonaktifkan Akun
                        </button>
                    @else
                        <form method="POST" action="{{ route('admin.anggota.aktif', $anggota) }}"
                              onsubmit="return confirm('Aktifkan kembali akun ini?')">
                            @csrf
                            <button type="submit" class="tb tb-biru w-100 justify-content-center">
                                <i class="bi bi-person-check"></i> Aktifkan Akun
                            </button>
                        </form>
                    @endif
                @endif
            </div>
            <p class="text-muted small px-3 pb-3 mb-0">Reset password mengembalikan password ke No. HP yang tersimpan saat ini.</p>
        </div>
    </div>
</div>

<div class="panel-dash" style="height:auto">
    <div class="judul"><span>Riwayat Akun</span></div>
    <div class="table-responsive">
        <table class="table tabel-dash">
            <thead>
                <tr><th>Waktu</th><th>Nama Saat Itu</th><th>Aksi</th><th>Keterangan</th><th>Dilakukan Oleh</th></tr>
            </thead>
            <tbody>
                @forelse ($riwayat as $r)
                    <tr>
                        <td class="text-nowrap">{{ $r->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $r->nama_saat_itu }}</td>
                        <td>{{ $r->aksi }}</td>
                        <td>{{ $r->keterangan ?: '-' }}</td>
                        <td>{{ $r->dilakukan_oleh_nama }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('anggota._modal-nonaktif')

<script>
    var teks = document.getElementById('teksPw');
    var tombol = document.getElementById('tombolPw');
    var tampak = false;
    tombol.addEventListener('click', function () {
        tampak = !tampak;
        teks.textContent = tampak ? teks.dataset.pw : '••••••••';
        tombol.textContent = tampak ? 'Sembunyikan' : 'Tampilkan';
    });
</script>
@endsection