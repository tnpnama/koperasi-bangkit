@extends('layouts.app')

@section('title', $anggota->exists ? 'Edit Anggota' : 'Tambah Anggota')
@section('subtitle', $anggota->exists ? 'Perbarui data anggota' : 'Buat akun anggota baru')

@section('content')
@php $edit = $anggota->exists; @endphp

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

    <form method="POST" class="px-3 pb-3"
          action="{{ $edit ? route('admin.anggota.update', $anggota) : route('admin.anggota.store') }}">
        @csrf
        @if ($edit) @method('PUT') @endif

        <div class="mb-3">
            <label class="form-label fw-bold small">Nama Lengkap</label>
            <input type="text" name="nama_lengkap" class="form-control"
                   value="{{ old('nama_lengkap', $anggota->nama_lengkap) }}" placeholder="Contoh: Siti Rahayu, S.Pd.">
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small">Username (untuk login)</label>
            <input type="text" name="username" class="form-control"
                   value="{{ old('username', $anggota->username) }}" placeholder="Contoh: Siti Rahayu, S.Pd.">
            <div class="form-text">Gunakan nama formal. Harus berbeda dengan akun lain.</div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small">NIP</label>
            <input type="text" name="nip" class="form-control"
                   value="{{ old('nip', $anggota->nip) }}" placeholder="Kosongkan jika Non-ASN">
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small">No. HP (WhatsApp)</label>
            <input type="text" name="no_hp" class="form-control"
                   value="{{ old('no_hp', $anggota->no_hp) }}" placeholder="08xxxxxxxxxx">
            <div class="form-text">Dipakai sebagai password awal dan untuk pesan WhatsApp dari koperasi.</div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small">Email</label>
            <input type="email" name="email" class="form-control"
                   value="{{ old('email', $anggota->email) }}" placeholder="nama@gmail.com">
            <div class="form-text">Kode verifikasi login dikirim ke email ini. Kalau dikosongkan, akun ini masuk tanpa kode.</div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-bold small">Jabatan</label>
            <select name="jabatan" class="form-select">
                @foreach (config('koperasi.jabatan') as $j)
                    <option value="{{ $j }}" @selected(old('jabatan', $anggota->jabatan ?: 'Anggota') === $j)>{{ $j }}</option>
                @endforeach
            </select>
            <div class="form-text">Jabatan hanya keterangan. Hak akses Admin diberikan oleh SuperAdmin di menu Kelola Akun.</div>
        </div>

        @if ($edit)
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="reset_password" value="1" id="resetPw">
                <label class="form-check-label" for="resetPw">
                    Reset password mengikuti No. HP di atas
                    <span class="text-muted small d-block">Centang jika akun ini diberikan ke anggota baru, atau No. HP berubah.</span>
                </label>
            </div>
        @else
            <div class="alert alert-info py-2 small">Password awal otomatis sama dengan No. HP.</div>
        @endif

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ $edit ? route('admin.anggota.show', $anggota) : route('admin.anggota.index') }}"
               class="btn btn-outline-dark">Batal</a>
            <button type="submit" class="tb tb-ungu">Simpan</button>
        </div>
    </form>
</div>
@endsection