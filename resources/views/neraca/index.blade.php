@extends('layouts.app')

@section('title', 'Neraca Keuangan')
@section('subtitle', 'Ringkasan keuangan koperasi')

@section('content')
@include('neraca._tab', ['aktif' => 'neraca'])
@php
    $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
    $namaBulan = config('koperasi.nama_bulan');
    $label = config('koperasi.jenis_singkat');
    $seimbang = $totalAktiva === $totalPasiva;
@endphp
<style>
    .panel-dash { height: auto; }
    .tabel-neraca td:last-child, .tabel-neraca th:last-child { text-align: right; white-space: nowrap; }
    .tabel-neraca .sub td { font-size: 13px; color: #666; }
    .tabel-neraca .sub td:first-child { padding-left: 28px; }
    .tabel-neraca .total td { font-weight: 700; background: #f4f4f8; }
</style>

<form method="GET" class="d-flex flex-wrap align-items-end gap-2 mb-3">
    <div>
        <label class="form-label fw-bold small mb-1">Periode</label>
        <div class="d-flex gap-2">
            <select name="bulan" class="form-select">
                @foreach ($namaBulan as $n => $nm)
                    <option value="{{ $n }}" @selected($n === $bulan)>{{ $nm }}</option>
                @endforeach
            </select>
            <select name="tahun" class="form-select">
                @foreach ($daftarTahun as $th)
                    <option value="{{ $th }}" @selected($th === $tahun)>{{ $th }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-dark">Tampilkan</button>
        </div>
    </div>
    <div class="ms-auto">
        <span class="badge text-bg-light border fs-6 fw-normal">
            Posisi per {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}
        </span>
    </div>
</form>

{{-- ===== 4 kartu ringkasan ===== --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--nila)">
            <i class="bi bi-bank ikon"></i>
            <div class="label">Total Aset</div>
            <div class="angka" style="font-size:1.7rem">{{ $rp($totalAktiva) }}</div>
            <div class="ket text-muted">Kas + piutang pinjaman</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--hijau)">
            <i class="bi bi-coin ikon"></i>
            <div class="label">Total Simpanan</div>
            <div class="angka" style="font-size:1.7rem">{{ $rp($simpanan) }}</div>
            <div class="ket text-muted">Semua anggota</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--ungu)">
            <i class="bi bi-cash-stack ikon"></i>
            <div class="label">Total Pinjaman</div>
            <div class="angka" style="font-size:1.7rem">{{ $rp($piutang) }}</div>
            <div class="ket text-muted">Pokok yang belum kembali</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--oranye)">
            <i class="bi bi-wallet2 ikon"></i>
            <div class="label">Kas Tersedia</div>
            <div class="angka" style="font-size:1.7rem">{{ $rp($kas) }}</div>
            <div class="ket text-muted">
                @if ($periodeIni && $dicadangkan > 0) {{ $rp($dicadangkan) }} sudah dicadangkan @else Uang yang ada di koperasi @endif
            </div>
        </div>
    </div>
</div>

@if ($kas < 0)
    <div class="alert alert-warning py-2">
        Kas bernilai minus. Periksa <strong>modal awal</strong> di menu <strong>Konfigurasi Sistem</strong>:
        pinjaman yang dicairkan lebih besar dari simpanan + modal + pembayaran yang masuk.
    </div>
@endif

{{-- ===== Aktiva dan Pasiva ===== --}}
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="panel-dash">
            <div class="judul"><span>Aktiva (Aset)</span></div>
            <table class="table tabel-dash tabel-neraca mb-0">
                <thead><tr><th>Keterangan</th><th>Jumlah</th></tr></thead>
                <tbody>
                    <tr><td>Kas &amp; Bank</td><td>{{ $rp($kas) }}</td></tr>
                    <tr><td>Piutang Pinjaman (pokok)</td><td>{{ $rp($piutang) }}</td></tr>
                    <tr class="total"><td>Total Aktiva</td><td>{{ $rp($totalAktiva) }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-dash">
            <div class="judul"><span>Pasiva (Kewajiban &amp; Modal)</span></div>
            <table class="table tabel-dash tabel-neraca mb-0">
                <thead><tr><th>Keterangan</th><th>Jumlah</th></tr></thead>
                <tbody>
                    <tr><td>Total Simpanan Anggota</td><td>{{ $rp($simpanan) }}</td></tr>
                    @foreach (\App\Support\Simpanan::JENIS as $j)
                        <tr class="sub"><td>{{ $label[$j] }}</td><td>{{ $rp($perJenis[$j]) }}</td></tr>
                    @endforeach
                    <tr><td>SHU Belum Dibagi (jasa &amp; denda diterima)</td><td>{{ $rp($jasaDiterima) }}</td></tr>
                    <tr><td>Modal Awal</td><td>{{ $rp($modal) }}</td></tr>
                    <tr class="total"><td>Total Pasiva</td><td>{{ $rp($totalPasiva) }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="alert {{ $seimbang ? 'alert-success' : 'alert-danger' }} py-2">
    @if ($seimbang)
        <i class="bi bi-check-circle-fill"></i> Neraca seimbang: Total Aktiva sama dengan Total Pasiva.
    @else
        <i class="bi bi-exclamation-triangle-fill"></i> Neraca belum seimbang (selisih {{ $rp($totalAktiva - $totalPasiva) }}). Mohon laporkan ke pembuat sistem.
    @endif
</div>

<div class="small text-muted">
    Cara hitung: Kas = simpanan + modal awal + pembayaran pinjaman yang masuk − pinjaman yang sudah dicairkan.
    Piutang = pinjaman dicairkan − bagian pokok yang sudah dibayar (bagian pokok diperkirakan menurut perbandingan pokok dan total tagihan tiap pinjaman).
    SHU Belum Dibagi = jasa dan denda yang sudah diterima, sampai pembagian SHU dibuat.
</div>
@endsection