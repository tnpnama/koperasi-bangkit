@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Selamat datang, ' . auth()->user()->nama_lengkap)

@section('content')
@php
    $super = auth()->user()->isSuperadmin();
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp
<style>
    .btn-mini { padding: 2px 10px; font-size: 13px; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="info-tanggal mb-3">
    <i class="bi bi-calendar3"></i> {{ $tanggal }} — Data diperbarui hari ini
</div>

{{-- ===== 4 kartu statistik ===== --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--nila)">
            <i class="bi bi-people-fill ikon"></i>
            <div class="label">Total Anggota</div>
            <div class="angka">{{ $totalAnggota }}</div>
            <div class="ket" style="color: var(--biru)">{{ $tidakAktif }} Tidak Aktif</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--hijau)">
            <i class="bi bi-coin ikon"></i>
            <div class="label">Total Simpanan</div>
            <div class="angka" title="{{ $rp($totalSimpanan) }}">{{ $totalSimpananRingkas }}</div>
            <div class="ket">Semua Anggota</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--ungu)">
            <i class="bi bi-cash-stack ikon"></i>
            <div class="label">Pinjaman Aktif</div>
            <div class="angka" title="{{ $rp($pinjamanAktif) }}">{{ $pinjamanAktifRingkas }}</div>
            <div class="ket">Sisa tagihan belum dibayar</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--oranye)">
            <i class="bi {{ $super ? 'bi-hourglass-split' : 'bi-calendar-event-fill' }} ikon"></i>
            @if ($super)
                <div class="label">Menunggu Persetujuan</div>
                <div class="angka">{{ $jumlahMenunggu }}</div>
                <div class="ket">Pengajuan Baru</div>
            @else
                <div class="label">Cicilan Jatuh Tempo</div>
                <div class="angka">{{ $jumlahCicilanBulanIni }}</div>
                <div class="ket">{{ $namaBulanIni }}</div>
            @endif
        </div>
    </div>
</div>

{{-- ===== 2 tabel ===== --}}
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        @if ($super)
            <div class="panel-dash">
                <div class="judul"><span>Menunggu Persetujuan</span><a href="{{ route('admin.persetujuan.index') }}">Lihat Semua →</a></div>
                <div class="table-responsive">
                    <table class="table tabel-dash">
                        <thead><tr><th>Nama</th><th>Jenis</th><th>Nominal</th><th>Aksi</th></tr></thead>
                        <tbody>
                            @forelse ($menunggu as $p)
                                <tr>
                                    <td><a href="{{ route('admin.pengajuan.show', $p) }}" class="text-decoration-none">{{ $p->nama_anggota }}</a></td>
                                    <td>{{ $p->labelJenis() }}</td>
                                    <td>{{ $rp($p->nominal) }}</td>
                                    <td class="text-nowrap">
                                        <form method="POST" action="{{ route('admin.persetujuan.setujui', $p) }}" class="d-inline"
                                              onsubmit="return confirm('Setujui pinjaman {{ $p->labelJenis() }} {{ $rp($p->nominal) }} untuk {{ addslashes($p->nama_anggota) }}?')">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-mini">Setuju</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.persetujuan.tolak', $p) }}" class="d-inline form-tolak"
                                              data-nama="{{ $p->nama_anggota }}">
                                            @csrf
                                            <input type="hidden" name="catatan" value="">
                                            <button type="submit" class="btn btn-outline-danger btn-mini">Tolak</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada pengajuan yang menunggu.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="panel-dash">
                <div class="judul"><span><i class="bi bi-clock-fill me-2"></i>Cicilan Jatuh Tempo</span><a href="{{ route('admin.pinjaman.index') }}">Lihat Semua →</a></div>
                <div class="table-responsive"><table class="table tabel-dash">@include('dashboard._cicilan')</table></div>
            </div>
        @endif
    </div>

    <div class="col-lg-6">
        @if ($super)
            <div class="panel-dash">
                <div class="judul"><span><i class="bi bi-clock-fill me-2"></i>Cicilan Jatuh Tempo</span><a href="{{ route('admin.pinjaman.index') }}">Lihat Semua →</a></div>
                <div class="table-responsive"><table class="table tabel-dash">@include('dashboard._cicilan')</table></div>
            </div>
        @else
            <div class="panel-dash">
                <div class="judul"><span>Pengajuan Pinjaman</span><a href="{{ route('admin.pengajuan.index') }}">Lihat Semua →</a></div>
                <div class="table-responsive">
                    <table class="table tabel-dash">
                        <thead><tr><th>Nama</th><th>Jenis</th><th>Nominal</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($pengajuanTerbaru as $p)
                                <tr>
                                    <td><a href="{{ route('admin.pengajuan.show', $p) }}" class="text-decoration-none">{{ $p->nama_anggota }}</a></td>
                                    <td>{{ $p->labelJenis() }}</td>
                                    <td>{{ $rp($p->nominal) }}</td>
                                    <td><span class="pill {{ $p->kelasPill() }}">{{ $p->labelStatus() }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada pengajuan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>

{{-- ===== Aksi cepat ===== --}}
<div class="panel-aksi">
    <div class="judul">Aksi Cepat</div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.simpanan-bulanan.index') }}" class="tb tb-ungu"><i class="bi bi-wallet2"></i> Input Simpanan Bulanan</a>
        <a href="{{ route('admin.pembayaran.index') }}" class="tb tb-hijau"><i class="bi bi-cash-stack"></i> Pembayaran Cicilan</a>
        <a href="{{ route('admin.anggota.index') }}" class="tb tb-biru"><i class="bi bi-people"></i> Kelola Data Anggota</a>
        <a href="#" class="tb tb-oranye" onclick="return false;"><i class="bi bi-file-earmark-bar-graph"></i> Hitung SHU Tahunan</a>
        <a href="#" class="tb tb-hijau" onclick="return false;"><i class="bi bi-whatsapp"></i> Pengingat WhatsApp</a>
        @if ($super)
            <a href="{{ route('admin.persetujuan.index') }}" class="tb tb-oranye"><i class="bi bi-check2-square"></i> Persetujuan Pinjaman</a>
            <a href="{{ route('admin.akun.index') }}" class="tb tb-gelap"><i class="bi bi-person-gear"></i> Kelola User Admin</a>
            <a href="{{ route('admin.konfigurasi.index') }}" class="tb tb-ungu"><i class="bi bi-sliders"></i> Konfigurasi Sistem</a>
        @endif
    </div>
</div>

@if ($super)
    @include('persetujuan._tolak-js')
@endif
@endsection