@extends('layouts.app')

@section('title', 'Detail Simpanan')
@section('subtitle', $anggota->nama_lengkap)

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $kartu = [
        ['Simpanan Pokok', 'pokok', 'var(--nila)', 'bi-bank'],
        ['Simpanan Wajib', 'wajib', 'var(--hijau)', 'bi-calendar-check'],
        ['SHR', 'shr', 'var(--oranye)', 'bi-gift'],
        ['Simpanan Lainnya', 'sukarela', 'var(--biru)', 'bi-piggy-bank'],
        ['Total Simpanan', 'total', 'var(--ungu)', 'bi-wallet2'],
    ];
    $pillTipe = ['Setoran' => 'pill-lunas', 'Penarikan' => 'pill-telat', 'Belum dibayar' => 'pill-belum'];
@endphp
<style>
    .kartu-stat .angka.kecil { font-size: 1.4rem; }
</style>

<div class="mb-3 d-flex flex-wrap gap-3">
    <a href="{{ route('admin.simpanan-data.index') }}" class="text-decoration-none">← Kembali ke Data Simpanan</a>
    <a href="{{ route('admin.anggota.show', $anggota) }}" class="text-decoration-none">Lihat data akun</a>
</div>

@if ($anggota->status !== 'aktif')
    <div class="alert alert-warning py-2">Akun ini <strong>nonaktif</strong>.
        @if ($saldo['total'] > 0) Saldo simpanan masih ada dan perlu ditarik. @endif
    </div>
@endif

<div class="row g-3 mb-3">
    @foreach ($kartu as [$nama, $kunci, $warna, $ikon])
        <div class="col-6 col-lg">
            <div class="kartu-stat" style="--c: {{ $warna }}">
                <i class="bi {{ $ikon }} ikon"></i>
                <div class="label">{{ $nama }}</div>
                <div class="angka kecil">{{ $rp($saldo[$kunci]) }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="panel-dash" style="height:auto">
    <div class="judul"><span>Riwayat Simpanan</span></div>
    <div class="table-responsive">
        <table class="table tabel-dash">
            <thead>
                <tr><th>Waktu</th><th>Jenis</th><th>Tipe</th><th>Nominal</th><th>Keterangan</th><th>Dicatat Oleh</th></tr>
            </thead>
            <tbody>
                @forelse ($riwayat as $r)
                    <tr>
                        <td class="text-nowrap">
                            {{ $r['waktu'] }}
                            @if ($r['atas_nama'] !== $anggota->nama_lengkap)
                                <div class="small text-muted">a.n. {{ $r['atas_nama'] }}</div>
                            @endif
                        </td>
                        <td>{{ $r['jenis'] }}</td>
                        <td><span class="pill {{ $pillTipe[$r['tipe']] }}">{{ $r['tipe'] }}</span></td>
                        <td class="fw-semibold {{ $r['tanda'] === '-' ? 'text-danger' : ($r['tanda'] === '+' ? 'text-success' : 'text-muted') }}">
                            {{ $r['tanda'] }}{{ $rp($r['nominal']) }}
                        </td>
                        <td>{{ $r['ket'] ?: '-' }}</td>
                        <td>{{ $r['oleh'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat simpanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection