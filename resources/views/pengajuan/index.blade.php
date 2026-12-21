@extends('layouts.app')

@section('title', 'Pengajuan Pinjaman')
@section('subtitle', 'Periksa pengajuan dan pantau antrean')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $review = $daftar->where('status', 'menunggu_review')->count();
@endphp

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="area-penuh tabel-pintar">
    <div class="row g-2">
        @foreach ([['Perlu Ditinjau', $review, 'bi-hourglass-split', 'var(--oranye)'], ['Dalam Antrean', $daftar->where('status', 'antrean')->count(), 'bi-people', 'var(--nila)'], ['Total Pengajuan', $daftar->count(), 'bi-journal-text', 'var(--biru)']] as [$label, $angka, $ikon, $warna])
            <div class="col-md-4">
                <div class="kartu-stat" style="--c: {{ $warna }}">
                    <i class="bi {{ $ikon }} ikon"></i>
                    <div class="label">{{ $label }}</div>
                    <div class="angka">{{ $angka }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="d-flex flex-wrap gap-2">
        <select class="form-select w-auto saring-jenis" aria-label="Jenis pinjaman">
            <option value="">Semua Jenis</option><option value="bulanan">Bulanan</option><option value="sebrakan">Sebrakan</option>
        </select>
        <input type="search" class="form-control cari" style="width:260px" placeholder="Cari nama anggota..." aria-label="Cari nama anggota">
    </div>

    <div class="panel-dash panel-tabel">
        <ul class="nav nav-tabs tab-simpanan px-3 pt-2">
            @foreach (['menunggu_review' => 'Perlu Ditinjau', 'antrean' => 'Antrean', '' => 'Semua'] as $k => $v)
                <li class="nav-item"><button type="button" class="nav-link {{ $k === ($review ? 'menunggu_review' : '') ? 'active' : '' }}" data-pane="paneDaftar" data-filter="{{ $k }}">{{ $v }} <span class="badge text-bg-light"></span></button></li>
            @endforeach
        </ul>

        <div class="gulung-tabel" id="paneDaftar">
            <table class="table tabel-dash table-hover mb-0">
                <thead><tr>
                    <th>No</th>
                    @include('pinjaman._th', ['k' => 'tgl', 'judul' => 'Tgl Pengajuan'])
                    @include('pinjaman._th', ['k' => 'nama', 'judul' => 'Nama'])
                    <th>Jenis</th>
                    @include('pinjaman._th', ['k' => 'nominal', 'judul' => 'Nominal', 'kelas' => 'text-end'])
                    <th>Tenor</th><th>Status</th><th class="text-end">Aksi</th>
                </tr></thead>
                <tbody>
                    @foreach ($daftar as $p)
                        <tr data-nama="{{ mb_strtolower($p->nama_anggota) }}" data-jenis="{{ $p->jenis }}" data-tab="{{ $p->status }}" data-tgl="{{ $p->created_at->format('Y-m-d H:i') }}" data-nominal="{{ $p->nominal }}">
                            <td class="no"></td>
                            <td>{{ $p->created_at->format('d/m/Y') }}</td>
                            <td>{{ $p->nama_anggota }}</td>
                            <td>{{ $p->labelJenis() }}</td>
                            <td class="text-end text-nowrap">{{ $rp($p->nominal) }}</td>
                            <td class="text-nowrap">{{ $p->tenorTeks() }}</td>
                            <td><span class="pill {{ $p->kelasPill() }}">{{ $p->labelStatus() }}</span>@if ($p->status === 'antrean') <small class="text-muted">#{{ $p->nomor_antrean }}</small>@endif</td>
                            <td class="text-end"><a href="{{ route('admin.pengajuan.show', $p) }}" class="btn btn-dark btn-sm py-0">{{ $p->status === 'menunggu_review' ? 'Periksa' : 'Detail' }}</a></td>
                        </tr>
                    @endforeach
                    <tr class="kosong"><td colspan="8" class="text-center text-muted py-4">Tidak ada pengajuan.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('pinjaman._tabel')
@endsection
