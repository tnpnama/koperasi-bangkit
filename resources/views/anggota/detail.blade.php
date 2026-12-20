@extends('layouts.app')

@section('title', 'Detail Anggota')
@section('subtitle', $anggota->nama_lengkap)

@section('content')
<style>
    .pill-abu { background: #e5e5ea; color: #666; }
    .daftar-syarat { list-style: none; padding: 0 16px 8px; margin: 0; }
    .daftar-syarat li { display: flex; gap: 10px; padding: 8px 0; border-top: 1px solid var(--garis); font-size: 14px; }
    .daftar-syarat li:first-child { border-top: 0; }
    .daftar-syarat .detail { color: #b02a37; font-size: 13px; }
</style>

@php
    $aktif = $anggota->isAktif();
    $sendiri = (int) $anggota->id === (int) auth()->id();
@endphp

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="mb-3">
    <a href="{{ route('admin.anggota.index', ['tab' => $aktif ? 'aktif' : 'nonaktif']) }}" class="text-decoration-none">← Kembali ke Daftar Anggota</a>
</div>

@if (! $bolehKelola)
    <div class="alert alert-info py-2">
        <i class="bi bi-info-circle"></i>
        @if ($sendiri)
            Ini akun Anda. Data akun Anda diubah lewat <a href="{{ route('profil.index') }}">halaman Profil</a> (Ajukan Perubahan Data).
        @else
            Akun Admin hanya bisa dikelola oleh SuperAdmin. Anda bisa melihat datanya di sini.
        @endif
    </div>
@endif

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="panel-dash">
            <div class="judul">
                <span>Informasi Akun</span>
                <span class="pill {{ $aktif ? 'pill-lunas' : 'pill-abu' }}">{{ $aktif ? 'Aktif' : 'Tidak Aktif' }}</span>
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
                            @if ($bolehKelola) <span class="text-muted small">isi email di Edit Data</span> @endif
                        @endif
                    </td>
                </tr>
                <tr><th>Jabatan</th><td>{{ $anggota->jabatan }}</td></tr>
                <tr><th>Hak Akses</th><td>{{ $anggota->is_admin ? 'Admin (pengurus)' : 'Anggota' }}</td></tr>
                <tr><th>Terdaftar sejak</th><td>{{ $anggota->created_at ? $anggota->created_at->format('d/m/Y') : '-' }}</td></tr>
                @if ($anggota->harus_ganti_password)
                    <tr><th>Password</th><td><span class="pill pill-belum">Belum diganti</span> <span class="text-muted small">masih password awal</span></td></tr>
                @endif
            </table>
        </div>
    </div>

    <div class="col-lg-5">
        @if ($bolehKelola)
            <div class="panel-dash mb-3" style="height:auto">
                <div class="judul"><span>Tindakan</span></div>
                <div class="px-3 pb-2 d-grid gap-2">
                    <a href="{{ route('admin.anggota.edit', $anggota) }}" class="tb tb-biru justify-content-center">
                        <i class="bi bi-pencil-square"></i> Edit Data
                    </a>

                    <form method="POST" action="{{ route('admin.anggota.reset', $anggota) }}"
                          onsubmit="return confirm('Reset password menjadi sama dengan No. HP? Pemilik akun wajib menggantinya saat masuk.')">
                        @csrf
                        <button type="submit" class="tb tb-oranye w-100 justify-content-center">
                            <i class="bi bi-key"></i> Reset Password
                        </button>
                    </form>

                    @if ($aktif)
                        <button type="button" class="tb tb-gelap w-100 justify-content-center"
                                data-bs-toggle="modal" data-bs-target="#modalNonaktif"
                                data-url="{{ route('admin.anggota.nonaktif', $anggota) }}"
                                data-nama="{{ $anggota->nama_lengkap }}"
                                @disabled($syarat && ! $syarat['ok'])>
                            <i class="bi bi-person-x"></i> Nonaktifkan Akun
                        </button>
                    @else
                        <form method="POST" action="{{ route('admin.anggota.aktif', $anggota) }}"
                              onsubmit="return confirm('Aktifkan kembali akun ini? Pastikan orangnya sama dengan pemilik akun.')">
                            @csrf
                            <button type="submit" class="tb tb-biru w-100 justify-content-center">
                                <i class="bi bi-person-check"></i> Aktifkan Akun
                            </button>
                        </form>
                    @endif
                </div>
                <p class="text-muted small px-3 pb-3 mb-0">Reset password mengembalikan password ke No. HP yang tersimpan saat ini.</p>
            </div>
        @endif

        @if ($aktif && $syarat)
            <div class="panel-dash" style="height:auto">
                <div class="judul">
                    <span>Syarat Penonaktifan</span>
                    <span class="pill {{ $syarat['ok'] ? 'pill-lunas' : 'pill-telat' }}">{{ $syarat['ok'] ? 'Terpenuhi' : 'Belum terpenuhi' }}</span>
                </div>
                <ul class="daftar-syarat">
                    @foreach ($syarat['syarat'] as $s)
                        <li>
                            <i class="bi {{ $s['ok'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }}"></i>
                            <div>
                                {{ $s['label'] }}
                                @if ($s['detail']) <div class="detail">{{ $s['detail'] }}</div> @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="text-muted small px-3 pb-3 mb-0">Akun hanya bisa dinonaktifkan kalau semua syarat terpenuhi.</p>
            </div>
        @elseif (! $aktif)
            <div class="panel-dash" style="height:auto">
                <div class="judul"><span>Akun Nonaktif</span></div>
                <p class="px-3 pb-3 mb-0 small">
                    @if ($infoNonaktif)
                        Dinonaktifkan pada <strong>{{ $infoNonaktif->created_at->format('d/m/Y') }}</strong> oleh {{ $infoNonaktif->dilakukan_oleh_nama }}.<br>
                        <span class="text-muted">{{ $infoNonaktif->keterangan }}</span>
                    @else
                        Akun ini nonaktif dan tidak bisa masuk.
                    @endif
                </p>
            </div>
        @endif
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

@if ($bolehKelola)
    @include('anggota._modal-nonaktif')
@endif
@endsection
