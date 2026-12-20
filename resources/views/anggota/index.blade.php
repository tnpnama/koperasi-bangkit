@extends('layouts.app')

@section('title', 'Kelola Data Anggota')
@section('subtitle', 'Manajemen data anggota koperasi')

@section('content')
<style>
    .pill-abu { background: #e5e5ea; color: #666; }
    .btn-mini { padding: 2px 10px; font-size: 13px; }
    .dropdown-menu .form-check { margin: 4px 10px; }
    .dropdown-menu .form-check-label { cursor: pointer; width: 100%; }
    .tab-anggota .nav-link { color: #555; font-weight: 600; }
    .tab-anggota .nav-link.active { color: var(--ungu); border-bottom-color: #fff; }
</style>

@php
    $saya = auth()->user();
    $jumlahDipilih = count($jabatanDipilih);
    $labelJabatan = $jumlahDipilih === 0
        ? 'Semua Jabatan'
        : ($jumlahDipilih === 1 ? $jabatanDipilih[0] : $jumlahDipilih . ' jabatan dipilih');
    $adaFilter = request('cari') || $jumlahDipilih > 0 || request('urut');
    $parameterTab = request()->except('page', 'tab');
    $nonaktif = $tab === 'nonaktif';
@endphp

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

{{-- ===== Tab Aktif dan Nonaktif ===== --}}
<ul class="nav nav-tabs tab-anggota mb-3">
    <li class="nav-item">
        <a class="nav-link {{ ! $nonaktif ? 'active' : '' }}" href="{{ route('admin.anggota.index', $parameterTab + ['tab' => 'aktif']) }}">
            Aktif <span class="pill pill-lunas ms-1">{{ $jumlah['aktif'] }}</span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $nonaktif ? 'active' : '' }}" href="{{ route('admin.anggota.index', $parameterTab + ['tab' => 'nonaktif']) }}">
            Nonaktif <span class="pill pill-abu ms-1">{{ $jumlah['nonaktif'] }}</span>
        </a>
    </li>
</ul>

<form method="GET" class="row g-2 mb-3">
    <input type="hidden" name="tab" value="{{ $tab }}">
    @if (request('urut'))
        <input type="hidden" name="urut" value="{{ request('urut') }}">
        <input type="hidden" name="arah" value="{{ request('arah') }}">
    @endif
    <div class="col-12 col-md">
        <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari nama / NIP...">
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
            <a href="{{ route('admin.anggota.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary">Reset</a>
        @endif
        <a href="{{ route('admin.anggota.create') }}" class="tb tb-ungu"><i class="bi bi-plus-lg"></i> Tambah Anggota</a>
    </div>
</form>

<div class="panel-dash" style="height:auto">
    <div class="judul"><span>Daftar Anggota {{ $nonaktif ? 'Nonaktif' : 'Aktif' }} ({{ $anggota->total() }})</span></div>

    <div class="table-responsive">
        <table class="table tabel-dash table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <x-kolom-urut kolom="nama" :urut="$urut" :arah="$arah">Nama Anggota</x-kolom-urut>
                    <x-kolom-urut kolom="nip" :urut="$urut" :arah="$arah">NIP</x-kolom-urut>
                    <x-kolom-urut kolom="jabatan" :urut="$urut" :arah="$arah">Jabatan</x-kolom-urut>
                    <x-kolom-urut kolom="no_hp" :urut="$urut" :arah="$arah">No. HP</x-kolom-urut>
                    @if ($nonaktif) <th>Dinonaktifkan</th> @endif
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($anggota as $i => $a)
                    @php $boleh = $a->bolehDikelolaOleh($saya); @endphp
                    <tr>
                        <td>{{ $anggota->firstItem() + $i }}</td>
                        <td>
                            {{ $a->nama_lengkap }}
                            @if ($a->is_admin) <span class="badge text-bg-dark ms-1">Admin</span> @endif
                            @if ($a->id === $saya->id) <span class="text-muted small">(Anda)</span> @endif
                        </td>
                        <td>{{ $a->nip ?: '-' }}</td>
                        <td>{{ $a->jabatan }}</td>
                        <td>{{ $a->no_hp }}</td>
                        @if ($nonaktif)
                            @php $info = $infoNonaktif[$a->id] ?? null; @endphp
                            <td class="small">
                                @if ($info)
                                    {{ $info->created_at->format('d/m/Y') }}<br>
                                    <span class="text-muted">{{ $info->keterangan }}</span>
                                @else
                                    -
                                @endif
                            </td>
                        @endif
                        <td class="text-nowrap">
                            <a href="{{ route('admin.anggota.show', $a) }}" class="btn btn-outline-dark btn-mini">Detail</a>
                            @if ($boleh)
                                <a href="{{ route('admin.anggota.edit', $a) }}" class="btn btn-outline-dark btn-mini">Edit</a>
                                @if ($a->status === 'aktif')
                                    <button type="button" class="btn btn-outline-danger btn-mini"
                                            data-bs-toggle="modal" data-bs-target="#modalNonaktif"
                                            data-url="{{ route('admin.anggota.nonaktif', $a) }}"
                                            data-nama="{{ $a->nama_lengkap }}">Nonaktifkan</button>
                                @else
                                    <form method="POST" action="{{ route('admin.anggota.aktif', $a) }}" class="d-inline"
                                          onsubmit="return confirm('Aktifkan kembali akun ini? Pastikan orangnya sama dengan pemilik akun.')">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success btn-mini">Aktifkan</button>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $nonaktif ? 7 : 6 }}" class="text-center text-muted py-4">
                        {{ $nonaktif ? 'Belum ada anggota yang dinonaktifkan.' : 'Tidak ada data anggota.' }}
                    </td></tr>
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
