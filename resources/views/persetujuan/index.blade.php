@extends('layouts.app')

@section('title', 'Persetujuan Pinjaman')
@section('subtitle', 'Keputusan akhir untuk pengajuan yang sudah disetujui Admin')

@section('content')
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp
<style>
    .btn-mini { padding: 2px 10px; font-size: 13px; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--oranye)">
            <i class="bi bi-hourglass-split ikon"></i>
            <div class="label">Menunggu Persetujuan</div>
            <div class="angka">{{ $menunggu->count() }}</div>
            <div class="ket text-muted">Menunggu keputusan Anda</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--hijau)">
            <i class="bi bi-cash-coin ikon"></i>
            <div class="label">Menunggu Pencairan</div>
            <div class="angka">{{ $siapCair->count() }}</div>
            <div class="ket text-muted">Sudah disetujui, dana belum cair</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--nila)">
            <i class="bi bi-bank ikon"></i>
            <div class="label">Dana Tersedia</div>
            <div class="angka" style="font-size:1.7rem">{{ $rp(max($dana['tersedia'], 0)) }}</div>
            <div class="ket text-muted">Setelah dikurangi dana yang dicadangkan</div>
        </div>
    </div>
</div>

<div class="panel-dash mb-3" style="height:auto">
    <div class="judul"><span>Menunggu Persetujuan Saya</span></div>
    <div class="table-responsive">
        <table class="table tabel-dash table-hover">
            <thead>
                <tr>
                    <th>No</th><th>Tgl Pengajuan</th><th>Nama</th><th>Jenis</th><th>Nominal</th>
                    <th>Tenor</th><th>Diteruskan Oleh</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($menunggu as $i => $p)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $p->created_at->format('d/m/Y') }}</td>
                        <td>{{ $p->nama_anggota }}</td>
                        <td>{{ $p->labelJenis() }}</td>
                        <td>{{ $rp($p->nominal) }}</td>
                        <td>{{ $p->tenorTeks() }}</td>
                        <td>
                            {{ $p->diproses_admin_nama ?: '-' }}
                            @if ($p->catatan_admin) <div class="small text-muted">{{ $p->catatan_admin }}</div> @endif
                        </td>
                        <td class="text-nowrap">
                            <a href="{{ route('admin.pengajuan.show', $p) }}" class="btn btn-outline-dark btn-mini">Tinjau</a>

                            <form method="POST" action="{{ route('admin.persetujuan.setujui', $p) }}" class="d-inline"
                                  onsubmit="return confirm('Setujui pinjaman {{ $p->labelJenis() }} {{ $rp($p->nominal) }} untuk {{ addslashes($p->nama_anggota) }}?')">
                                @csrf
                                <button type="submit" class="btn btn-success btn-mini"><i class="bi bi-check2"></i> Setuju</button>
                            </form>

                            <form method="POST" action="{{ route('admin.persetujuan.tolak', $p) }}" class="d-inline form-tolak"
                                  data-nama="{{ $p->nama_anggota }}">
                                @csrf
                                <input type="hidden" name="catatan" value="">
                                <button type="submit" class="btn btn-outline-danger btn-mini"><i class="bi bi-x-lg"></i> Tolak</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pengajuan yang menunggu persetujuan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="panel-dash" style="height:auto">
    <div class="judul"><span>Sudah Disetujui, Menunggu Pencairan</span></div>
    <div class="table-responsive">
        <table class="table tabel-dash table-hover">
            <thead>
                <tr><th>No</th><th>Nama</th><th>Jenis</th><th>Nominal</th><th>Disetujui Oleh</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($siapCair as $i => $p)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $p->nama_anggota }}</td>
                        <td>{{ $p->labelJenis() }}</td>
                        <td>{{ $rp($p->nominal) }}</td>
                        <td>
                            {{ $p->diproses_superadmin_nama }}
                            <div class="small text-muted">{{ $p->diproses_superadmin_pada?->format('d/m/Y H:i') }}</div>
                        </td>
                        <td>
                            <a href="{{ route('admin.pengajuan.show', $p) }}" class="btn btn-outline-dark btn-mini">Cairkan Dana</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pinjaman yang menunggu pencairan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('persetujuan._tolak-js')
@endsection
