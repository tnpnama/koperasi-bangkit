@extends('layouts.app')

@section('title', $anggota->exists ? 'Edit Anggota' : 'Tambah Anggota')
@section('subtitle', $anggota->exists ? 'Perbarui data anggota' : 'Buat akun anggota baru')

@section('content')
@php
    $edit = $anggota->exists;
    $emailWajib = config('koperasi.email_wajib');
@endphp

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="panel-dash" style="max-width:720px; height:auto">
    <div class="judul"><span>Informasi Anggota</span></div>

    <form method="POST" class="px-3 pb-3" autocomplete="off"
          action="{{ $edit ? route('admin.anggota.update', $anggota) : route('admin.anggota.store') }}">
        @csrf
        @if ($edit) @method('PUT') @endif

        <div class="mb-3">
            <label class="form-label fw-bold small" for="nama_lengkap">Nama Lengkap</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" maxlength="255" required
                   value="{{ old('nama_lengkap', $anggota->nama_lengkap) }}" placeholder="Contoh: Siti Rahayu, S.Pd.">
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small" for="username">Username (untuk login)</label>
            <input type="text" id="username" name="username" class="form-control" maxlength="255" required
                   value="{{ old('username', $anggota->username) }}" placeholder="Contoh: Siti Rahayu, S.Pd.">
            <div class="form-text">Gunakan nama formal. Harus berbeda dengan akun lain.</div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small" for="nip">NIP</label>
            <input type="text" id="nip" name="nip" class="form-control" maxlength="30"
                   value="{{ old('nip', $anggota->nip) }}" placeholder="Kosongkan jika Non-ASN">
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small" for="no_hp">No. HP (WhatsApp)</label>
            <input type="text" id="no_hp" name="no_hp" class="form-control" inputmode="numeric" required
                   value="{{ old('no_hp', $anggota->no_hp) }}" placeholder="08xxxxxxxxxx">
            <div class="form-text">
                Dipakai sebagai password awal dan untuk pesan WhatsApp dari koperasi.
                @if ($edit) Mengubah No. HP tidak mengubah password. Pakai Reset Password di halaman detail kalau perlu. @endif
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small" for="email">Email @if ($emailWajib) <span class="text-danger">*</span> @endif</label>
            <input type="email" id="email" name="email" class="form-control" maxlength="255" @required($emailWajib)
                   value="{{ old('email', $anggota->email) }}" placeholder="nama@gmail.com">
            <div class="form-text">
                Kode verifikasi login dikirim ke email ini.
                @unless ($emailWajib) Kalau dikosongkan, akun ini masuk tanpa kode. @endunless
            </div>
        </div>

        <div class="alert alert-info py-2 small">
            NIP, No. HP, dan email tidak boleh sama dengan anggota lain, termasuk akun yang sudah nonaktif.
            Jabatan pengurus diberikan oleh SuperAdmin saat akun dijadikan Admin (menu Kelola Akun).
            @unless ($edit) Password awal otomatis sama dengan No. HP dan wajib diganti saat login pertama. @endunless
        </div>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ $edit ? route('admin.anggota.show', $anggota) : route('admin.anggota.index') }}"
               class="btn btn-outline-dark">Batal</a>
            <button type="submit" class="tb tb-ungu">Simpan</button>
        </div>
    </form>
</div>
@endsection
