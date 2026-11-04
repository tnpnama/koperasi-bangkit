@extends('layouts.app')

@section('title', 'Data Simpanan')
@section('subtitle', 'Rekap simpanan seluruh anggota')

@section('content')
@php
    $namaBulan = config('koperasi.nama_bulan');
    $singkat = config('koperasi.jenis_singkat');
    $warna = ['pokok' => 'var(--nila)', 'wajib' => 'var(--hijau)', 'shr' => 'var(--oranye)', 'sukarela' => 'var(--biru)'];
    $ikon = ['pokok' => 'bi-bank', 'wajib' => 'bi-calendar-check', 'shr' => 'bi-gift', 'sukarela' => 'bi-piggy-bank'];
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp
<style>
    .kartu-stat .angka.kecil { font-size: 1.6rem; }
</style>

<div class="row g-3 mb-3">
    @foreach (['pokok', 'wajib', 'shr', 'sukarela'] as $j)
        <div class="col-6 col-xl-3">
            <div class="kartu-stat" style="--c: {{ $warna[$j] }}">
                <i class="bi {{ $ikon[$j] }} ikon"></i>
                <div class="label">Total {{ $singkat[$j] === 'Lainnya' ? 'Sukarela' : ($j === 'shr' ? 'SHR' : 'Sim. ' . $singkat[$j]) }}</div>
                <div class="angka kecil">{{ $rp($totalJenis[$j]) }}</div>
                <div class="ket text-muted">per akhir {{ $namaBulan[$bulan] }} {{ $tahun }}</div>
            </div>
        </div>
    @endforeach
</div>

<form method="GET" class="row g-2 mb-3 align-items-end">
    <div class="col-6 col-md-auto">
        <label class="form-label small fw-bold mb-1">Bulan</label>
        <select name="bulan" class="form-select">
            @foreach ($namaBulan as $n => $nm)
                <option value="{{ $n }}" @selected($n === $bulan)>{{ $nm }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <label class="form-label small fw-bold mb-1">Tahun</label>
        <select name="tahun" class="form-select">
            @foreach ($daftarTahun as $th)
                <option value="{{ $th }}" @selected($th === $tahun)>{{ $th }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <label class="form-label small fw-bold mb-1">Jenis</label>
        <select name="jenis" class="form-select">
            <option value="">Semua Jenis</option>
            @foreach (config('koperasi.jenis_simpanan') as $kode => $nama)
                <option value="{{ $kode }}" @selected($jenis === $kode)>{{ $nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md">
        <label class="form-label small fw-bold mb-1">Cari</label>
        <input type="text" name="cari" value="{{ $cari }}" class="form-control" placeholder="Cari nama anggota...">
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
        <button type="submit" class="btn btn-dark">Tampilkan</button>
        @if ($jenis || $cari)
            <a href="{{ route('admin.simpanan-data.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

<div class="panel-dash" style="height:auto">
    <div class="judul">
        <span>Saldo per akhir {{ $namaBulan[$bulan] }} {{ $tahun }}</span>
        <span class="small text-muted fw-normal">{{ $daftar->count() }} anggota</span>
    </div>

    <div class="table-responsive">
        <table class="table tabel-dash table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Anggota</th>
                    @foreach ($jenisTampil as $j)
                        <th>{{ $j === 'shr' ? 'SHR' : ($j === 'sukarela' ? 'Sim. Lainnya' : 'Sim. ' . $singkat[$j]) }}</th>
                    @endforeach
                    @if (count($jenisTampil) > 1) <th>Total</th> @endif
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $i => $d)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            {{ $d->nama }}
                            @unless ($d->aktif)
                                <span class="badge text-bg-warning ms-1" title="Akun nonaktif tetapi saldo belum ditarik">nonaktif, ada saldo</span>
                            @endunless
                        </td>
                        @foreach ($jenisTampil as $j)
                            <td>{{ $rp($d->saldo[$j]) }}</td>
                        @endforeach
                        @if (count($jenisTampil) > 1)
                            <td class="fw-semibold">{{ $rp(array_sum($d->saldo)) }}</td>
                        @endif
                        <td>
                            <a href="{{ route('admin.simpanan-data.show', $d->id) }}" class="btn btn-outline-dark btn-sm py-0">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($jenisTampil) + 4 }}" class="text-center text-muted py-4">Tidak ada data.</td></tr>
                @endforelse
            </tbody>
            @if ($daftar->count() > 0)
                <tfoot>
                    <tr class="fw-bold" style="background:#f5f5fa">
                        <td colspan="2">JUMLAH (yang ditampilkan)</td>
                        @foreach ($jenisTampil as $j)
                            <td>{{ $rp($daftar->sum(fn ($x) => $x->saldo[$j])) }}</td>
                        @endforeach
                        @if (count($jenisTampil) > 1)
                            <td>{{ $rp($daftar->sum(fn ($x) => array_sum($x->saldo))) }}</td>
                        @endif
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection