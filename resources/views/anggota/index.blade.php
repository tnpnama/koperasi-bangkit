@extends('layouts.app')

@section('title', 'Kelola Data Anggota')
@section('subtitle', 'Manajemen data anggota koperasi')

@section('content')
<style>
    .pill-abu { background: #e5e5ea; color: #666; }
    .btn-mini { padding: 2px 10px; font-size: 13px; }
    .dropdown-menu .form-check { margin: 4px 10px; }
    .dropdown-menu .form-check-label { cursor: pointer; width: 100%; }
</style>

@php
    $jumlahDipilih = count($jabatanDipilih);
    $labelJabatan = $jumlahDipilih === 0
        ? 'Semua Jabatan'
        : ($jumlahDipilih === 1 ? $jabatanDipilih[0] : $jumlahDipilih . ' jabatan dipilih');
    $adaFilter = request('cari') || request('status') || $jumlahDipilih > 0;
@endphp

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<form method="GET" class="row g-2 mb-3">
    <div class="col-12 col-md">
        <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari nama / NIP...">
    </div>
    <div class="col-6 col-md-auto">
        <select name="status" class="form-select">
            <option value="">Semua Status</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Tidak Aktif</option>
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle w-100 text-start bg-white text-dark" type="button"
                    data-bs-toggle="dropdown" data-bs-auto-close="outside" style="min-width:190px">
                {{ $labelJabatan }}
            </button>
            <ul class="dropdown-menu py-2" style="min-width:230px">
                @foreach ($daftarJabatan as $j)
                    <li>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="jabatan[]" value="{{ $j }}"
                                   id="jab{{ $loop->index }}" @checked(in_array($j, $jabatanDipilih))>
                            <label class="form-check-label" for="jab{{ $loop->index }}">{{ $j }}</label>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
        <button type="submit" class="btn btn-outline-dark"><i class="bi bi-search"></i> Terapkan</button>
        @if ($adaFilter)
            <a href="{{ route('admin.anggota.index') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
        <a href="{{ route('admin.anggota.create') }}" class="tb tb-ungu"><i class="bi bi-plus-lg"></i> Tambah Anggota</a>
    </div>
</form>

<div class="panel-dash" style="height:auto">
    <div class="judul"><span>Daftar Anggota ({{ $total }} anggota)</span></div>

    <div class="table-responsive">
        <table class="table tabel-dash table-hover">
            <thead>
                <tr>
                    <th>No</th><th>Nama Anggota</th><th>NIP</th><th>Jabatan</th>
                    <th>No. HP</th><th>Status</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($anggota as $i => $a)
                    <tr>
                        <td>{{ $anggota->firstItem() + $i }}</td>
                        <td>
                            {{ $a->nama_lengkap }}
                            @if ($a->is_admin) <span class="badge text-bg-dark ms-1">Admin</span> @endif
                        </td>
                        <td>{{ $a->nip ?: '-' }}</td>
                        <td>{{ $a->jabatan }}</td>
                        <td>{{ $a->no_hp }}</td>
                        <td>
                            <span class="pill {{ $a->status === 'aktif' ? 'pill-lunas' : 'pill-abu' }}">
                                {{ $a->status === 'aktif' ? 'Aktif' : 'Tidak Aktif' }}
                            </span>
                        </td>
                        <td class="text-nowrap">
                            <a href="{{ route('admin.anggota.show', $a) }}" class="btn btn-outline-dark btn-mini">Detail</a>
                            <a href="{{ route('admin.anggota.edit', $a) }}" class="btn btn-outline-dark btn-mini">Edit</a>
                            @if ($a->id !== auth()->id())
                                @if ($a->status === 'aktif')
                                    <button type="button" class="btn btn-outline-danger btn-mini"
                                            data-bs-toggle="modal" data-bs-target="#modalNonaktif"
                                            data-url="{{ route('admin.anggota.nonaktif', $a) }}"
                                            data-nama="{{ $a->nama_lengkap }}">Non-aktif</button>
                                @else
                                    <form method="POST" action="{{ route('admin.anggota.aktif', $a) }}" class="d-inline"
                                          onsubmit="return confirm('Aktifkan kembali akun ini?')">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success btn-mini">Aktifkan</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data anggota.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center p-3 gap-2">
        <small class="text-muted">
            Menampilkan {{ $anggota->firstItem() ?? 0 }}–{{ $anggota->lastItem() ?? 0 }} dari {{ $anggota->total() }} anggota
        </small>
        {{ $anggota->links('pagination::bootstrap-5') }}
    </div>
</div>

@include('anggota._modal-nonaktif')
@endsection