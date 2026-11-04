@extends('layouts.app')

@section('title', 'Data Pinjaman')
@section('subtitle', 'Daftar seluruh pinjaman anggota yang sudah cair')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $pillStatus = ['aktif' => 'pill-biru', 'terlambat' => 'pill-telat', 'lunas' => 'pill-lunas'];
    $labelStatus = ['aktif' => 'Aktif', 'terlambat' => 'Terlambat', 'lunas' => 'Lunas'];
@endphp
<style>
    .btn-mini { padding: 2px 10px; font-size: 13px; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--ungu)">
            <i class="bi bi-cash-stack ikon"></i>
            <div class="label">Total Pinjaman Aktif</div>
            <div class="angka" style="font-size:1.7rem">{{ $rp($ringkas['sisa']) }}</div>
            <div class="ket text-muted">Sisa tagihan (pokok + jasa)</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--nila)">
            <i class="bi bi-people-fill ikon"></i>
            <div class="label">Jumlah Peminjam</div>
            <div class="angka">{{ $ringkas['peminjam'] }}</div>
            <div class="ket text-muted">Anggota dengan pinjaman aktif</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--oranye)">
            <i class="bi bi-exclamation-triangle-fill ikon"></i>
            <div class="label">Terlambat Bayar</div>
            <div class="angka">{{ $ringkas['terlambat'] }}</div>
            <div class="ket text-muted">Pinjaman lewat jatuh tempo</div>
        </div>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-6 col-md-auto">
        <select name="jenis" class="form-select">
            <option value="">Semua Jenis</option>
            <option value="bulanan" @selected(request('jenis') === 'bulanan')>Bulanan</option>
            <option value="sebrakan" @selected(request('jenis') === 'sebrakan')>Sebrakan</option>
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <select name="status" class="form-select">
            <option value="">Semua Status</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            <option value="terlambat" @selected(request('status') === 'terlambat')>Terlambat</option>
            <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
        </select>
    </div>
    <div class="col-12 col-md">
        <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari nama...">
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
        <button type="submit" class="btn btn-outline-dark"><i class="bi bi-search"></i> Terapkan</button>
        @if (request('jenis') || request('status') || request('cari'))
            <a href="{{ route('admin.pinjaman.index') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="panel-dash" style="height:auto">
    <div class="table-responsive">
        <table class="table tabel-dash table-hover">
            <thead>
                <tr>
                    <th>No</th><th>Nama</th><th>Jenis</th><th>Total Pinjaman</th><th>Sisa</th>
                    <th>Cicilan/bln</th><th style="min-width:120px">Progress</th><th>Status</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $i => $p)
                    @php
                        $status = $p->statusTampil();
                        $persen = $p->persenLunas();
                    @endphp
                    <tr>
                        <td>{{ $daftar->firstItem() + $i }}</td>
                        <td>{{ $p->nama_anggota }}</td>
                        <td>{{ $p->labelJenis() }}</td>
                        <td>{{ $rp($p->total_bayar) }}</td>
                        <td>{{ $rp($p->sisaTagihan()) }}</td>
                        <td>{{ $p->jenis === 'bulanan' ? $rp($p->cicilan_per_bulan) : 'Bebas' }}</td>
                        <td>
                            <div class="progress" style="height:8px">
                                <div class="progress-bar" style="width: {{ $persen }}%; background: var(--hijau)"></div>
                            </div>
                            <small class="text-muted">{{ $persen }}%</small>
                        </td>
                        <td><span class="pill {{ $pillStatus[$status] }}">{{ $labelStatus[$status] }}</span></td>
                        <td><a href="{{ route('admin.pinjaman.show', $p) }}" class="btn btn-outline-dark btn-mini">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">Belum ada pinjaman yang cair.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center p-3 gap-2">
        <small class="text-muted">
            Menampilkan {{ $daftar->firstItem() ?? 0 }}–{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} pinjaman
        </small>
        {{ $daftar->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
