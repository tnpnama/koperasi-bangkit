@extends('layouts.app')

@section('title', 'Data Pinjaman')
@section('subtitle', 'Daftar seluruh pinjaman anggota yang sudah cair')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $pill = ['aktif' => 'pill-biru', 'terlambat' => 'pill-telat', 'lunas' => 'pill-lunas'];
    $awal = in_array(request('status'), ['aktif', 'terlambat', 'lunas'], true) ? request('status') : '';
@endphp

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="area-penuh tabel-pintar">
    <div class="row g-2">
        @foreach ([['Sisa Tagihan Aktif', $rp($ringkas['sisa']), 'bi-cash-stack', 'var(--ungu)'], ['Jumlah Peminjam', $ringkas['peminjam'], 'bi-people-fill', 'var(--nila)'], ['Pinjaman Terlambat', $ringkas['terlambat'], 'bi-exclamation-triangle-fill', 'var(--oranye)']] as [$label, $angka, $ikon, $warna])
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
        <input type="search" class="form-control cari" style="width:260px" value="{{ request('cari') }}" placeholder="Cari nama anggota..." aria-label="Cari nama anggota">
    </div>

    <div class="panel-dash panel-tabel">
        <ul class="nav nav-tabs tab-simpanan px-3 pt-2">
            @foreach (['' => 'Semua', 'aktif' => 'Aktif', 'terlambat' => 'Terlambat', 'lunas' => 'Lunas'] as $k => $v)
                <li class="nav-item"><button type="button" class="nav-link {{ $awal === $k ? 'active' : '' }}" data-pane="paneDaftar" data-filter="{{ $k }}">{{ $v }} <span class="badge text-bg-light"></span></button></li>
            @endforeach
        </ul>

        <div class="gulung-tabel" id="paneDaftar">
            <table class="table tabel-dash table-hover mb-0">
                <thead><tr>
                    <th>No</th>
                    @include('pinjaman._th', ['k' => 'nama', 'judul' => 'Nama'])
                    <th>Jenis</th>
                    @include('pinjaman._th', ['k' => 'total', 'judul' => 'Total + Jasa', 'kelas' => 'text-end'])
                    @include('pinjaman._th', ['k' => 'sisa', 'judul' => 'Sisa', 'kelas' => 'text-end'])
                    <th class="text-end">Cicilan/bln</th>
                    @include('pinjaman._th', ['k' => 'persen', 'judul' => 'Progres'])
                    <th>Status</th><th class="text-end">Aksi</th>
                </tr></thead>
                <tbody>
                    @foreach ($daftar as $p)
                        @php $status = $p->statusTampil(); $persen = $p->persenLunas(); @endphp
                        {{-- Pinjaman terlambat tetap termasuk pinjaman aktif --}}
                        <tr data-nama="{{ mb_strtolower($p->nama_anggota) }}" data-jenis="{{ $p->jenis }}" data-tab="{{ $status === 'terlambat' ? 'aktif terlambat' : $status }}"
                            data-total="{{ $p->total_bayar }}" data-sisa="{{ $p->sisaTagihan() }}" data-persen="{{ $persen }}">
                            <td class="no"></td>
                            <td><a href="{{ route('admin.pinjaman.show', $p) }}" class="text-decoration-none">{{ $p->nama_anggota }}</a></td>
                            <td>{{ $p->labelJenis() }}</td>
                            <td class="text-end text-nowrap">{{ $rp($p->total_bayar) }}</td>
                            <td class="text-end text-nowrap">{{ $rp($p->sisaTagihan()) }}</td>
                            <td class="text-end text-nowrap">{{ $p->jenis === 'bulanan' ? $rp($p->cicilan_per_bulan) : 'Bebas' }}</td>
                            <td style="min-width:110px">
                                <div class="progress" style="height:8px"><div class="progress-bar" style="width: {{ $persen }}%; background: var(--hijau)"></div></div>
                                <small class="text-muted">{{ $persen }}%</small>
                            </td>
                            <td><span class="pill {{ $pill[$status] }}">{{ ucfirst($status) }}</span></td>
                            <td class="text-end text-nowrap">
                                @if ($p->status === 'aktif') <a href="{{ route('admin.pembayaran.index', ['pinjaman' => $p->id]) }}" class="btn btn-outline-dark btn-sm py-0">Bayar</a> @endif
                                <a href="{{ route('admin.pinjaman.show', $p) }}" class="btn btn-dark btn-sm py-0">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                    <tr class="kosong"><td colspan="9" class="text-center text-muted py-4">Tidak ada pinjaman.</td></tr>
                </tbody>
            </table>
            <div class="px-3 py-2 d-flex justify-content-end gap-4 fw-bold small position-sticky bottom-0" style="background:#f5f5fa; border-top:1px solid var(--garis)">
                <span>JUMLAH (yang ditampilkan)</span>
                <span>Total + Jasa <span data-jumlah="total"></span></span>
                <span>Sisa <span data-jumlah="sisa"></span></span>
            </div>
        </div>
    </div>
</div>

@include('pinjaman._tabel')
@endsection
