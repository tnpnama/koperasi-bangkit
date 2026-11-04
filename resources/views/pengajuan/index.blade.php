@extends('layouts.app')

@section('title', 'Pengajuan Pinjaman')
@section('subtitle', 'Kelola pengajuan pinjaman anggota')

@section('content')
<style>
    .btn-mini { padding: 2px 10px; font-size: 13px; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--oranye)">
            <i class="bi bi-hourglass-split ikon"></i>
            <div class="label">Menunggu Review</div>
            <div class="angka">{{ $jumlah['review'] }}</div>
            <div class="ket text-muted">Perlu diputuskan Admin</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--biru)">
            <i class="bi bi-send-check ikon"></i>
            <div class="label">Disetujui Admin</div>
            <div class="angka">{{ $jumlah['admin'] }}</div>
            <div class="ket text-muted">Menunggu SuperAdmin</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--nila)">
            <i class="bi bi-people ikon"></i>
            <div class="label">Dalam Antrean</div>
            <div class="angka">{{ $jumlah['antrean'] }}</div>
            <div class="ket text-muted">Menunggu dana cukup</div>
        </div>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-6 col-md-auto">
        <select name="status" class="form-select">
            <option value="">Semua Status</option>
            @foreach (config('pinjaman.status') as $kode => $nama)
                <option value="{{ $kode }}" @selected(request('status') === $kode)>{{ $nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <select name="jenis" class="form-select">
            <option value="">Semua Jenis</option>
            <option value="bulanan" @selected(request('jenis') === 'bulanan')>Bulanan</option>
            <option value="sebrakan" @selected(request('jenis') === 'sebrakan')>Sebrakan</option>
        </select>
    </div>
    <div class="col-12 col-md">
        <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari nama...">
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
        <button type="submit" class="btn btn-outline-dark"><i class="bi bi-search"></i> Terapkan</button>
        @if (request('status') || request('jenis') || request('cari'))
            <a href="{{ route('admin.pengajuan.index') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="panel-dash" style="height:auto">
    <div class="table-responsive">
        <table class="table tabel-dash table-hover">
            <thead>
                <tr>
                    <th>No</th><th>Tgl Pengajuan</th><th>Nama</th><th>Jenis</th>
                    <th>Nominal</th><th>Tenor</th><th>Status</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $i => $p)
                    <tr>
                        <td>{{ $daftar->firstItem() + $i }}</td>
                        <td>{{ $p->created_at->format('d/m/Y') }}</td>
                        <td>{{ $p->nama_anggota }}</td>
                        <td>{{ $p->labelJenis() }}</td>
                        <td>Rp {{ number_format($p->nominal, 0, ',', '.') }}</td>
                        <td>{{ $p->tenorTeks() }}</td>
                        <td>
                            <span class="pill {{ $p->kelasPill() }}">{{ $p->labelStatus() }}</span>
                            @if ($p->status === 'antrean') <small class="text-muted">#{{ $p->nomor_antrean }}</small> @endif
                        </td>
                        <td><a href="{{ route('admin.pengajuan.show', $p) }}" class="btn btn-outline-dark btn-mini">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada pengajuan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center p-3 gap-2">
        <small class="text-muted">
            Menampilkan {{ $daftar->firstItem() ?? 0 }}–{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} pengajuan
        </small>
        {{ $daftar->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection