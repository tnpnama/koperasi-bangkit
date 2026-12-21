@extends('layouts.app')

@section('title', 'Detail Pinjaman')
@section('subtitle', $pinjaman->nama_anggota . ' — Pinjaman ' . $pinjaman->labelJenis())

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $status = $pinjaman->statusTampil();
    $pillStatus = ['aktif' => 'pill-biru', 'terlambat' => 'pill-telat', 'lunas' => 'pill-lunas'];
    $labelStatus = ['aktif' => 'Aktif', 'terlambat' => 'Terlambat', 'lunas' => 'Lunas'];
    $baris = $pratinjau['baris'] ?? null;
    $sumber = \App\Support\Penagihan::SUMBER;
    $persenDenda = str_replace('.', ',', config('pinjaman.denda_persen', config('pinjaman.jasa_persen')));
@endphp
<style>
    .tabel-info th { font-weight: 500; width: 48%; }
    .tabel-info td { text-align: right; font-weight: 600; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="mb-3 d-flex flex-wrap gap-3">
    <a href="{{ route('admin.pinjaman.index') }}" class="text-decoration-none">← Kembali ke Data Pinjaman</a>
    <a href="{{ route('admin.pengajuan.show', $pinjaman->pengajuan_id) }}" class="text-decoration-none">Lihat pengajuan &amp; riwayat proses</a>
    <div class="ms-auto d-flex gap-2">
        <a href="{{ route('admin.laporan.surat', [$pinjaman, 'perjanjian']) }}" class="btn btn-outline-dark btn-sm" target="_blank"><i class="bi bi-printer"></i> Surat Perjanjian</a>
        <a href="{{ route('admin.laporan.surat', [$pinjaman, 'piutang']) }}" class="btn btn-outline-dark btn-sm" target="_blank"><i class="bi bi-printer"></i> Surat Piutang</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="panel-dash">
            <div class="judul">
                <span>Informasi Pinjaman</span>
                <span class="pill {{ $pillStatus[$status] }}">{{ $labelStatus[$status] }}</span>
            </div>
            <table class="table tabel-dash tabel-info mb-0">
                <tr><th>Peminjam</th><td>{{ $pinjaman->nama_anggota }}</td></tr>
                <tr><th>Jenis</th><td>{{ $pinjaman->labelJenis() }}</td></tr>
                <tr><th>Pokok pinjaman</th><td>{{ $rp($pinjaman->nominal) }}</td></tr>
                <tr><th>{{ $pinjaman->jenis === 'bulanan' ? 'Lama cicilan' : 'Batas pelunasan' }}</th><td>{{ $pinjaman->tenor }} bulan</td></tr>
                <tr><th>Jasa</th><td>{{ $rp($pinjaman->jasa_total) }}</td></tr>
                <tr><th>Total tagihan</th><td>{{ $rp($pinjaman->total_bayar) }}</td></tr>
                <tr>
                    <th>Cicilan per bulan</th>
                    <td>{{ $pinjaman->jenis === 'bulanan' ? $rp($pinjaman->cicilan_per_bulan) : 'Bebas, kapan saja' }}</td>
                </tr>
                <tr><th>Tanggal cair</th><td>{{ $pinjaman->tanggal_cair->format('d/m/Y') }} ({{ $pinjaman->metode_cair === 'transfer' ? 'transfer' : 'tunai' }})</td></tr>
                <tr><th>Dicairkan oleh</th><td>{{ $pinjaman->dicairkan_oleh_nama }}</td></tr>
                @if ($pinjaman->catatan)
                    <tr><th>Catatan</th><td>{{ $pinjaman->catatan }}</td></tr>
                @endif
                @if ($pinjaman->tanggal_lunas)
                    <tr><th>Tanggal lunas</th><td>{{ $pinjaman->tanggal_lunas->format('d/m/Y') }}</td></tr>
                @endif
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-dash">
            <div class="judul"><span>Tagihan per {{ $per->format('d/m/Y') }}</span></div>

            @if ($pratinjau)
                <table class="table tabel-dash tabel-info mb-0">
                    <tr><th>Sisa tagihan (pokok + jasa)</th><td>{{ $rp($pratinjau['tagihan']) }}</td></tr>
                    <tr>
                        <th>Denda keterlambatan</th>
                        <td class="{{ $pratinjau['denda'] > 0 ? 'text-danger' : '' }}">{{ $rp($pratinjau['denda']) }}</td>
                    </tr>
                    <tr><th>Total harus dibayar</th><td>{{ $rp($pratinjau['total']) }}</td></tr>
                    <tr>
                        <th>{{ $pinjaman->jenis === 'bulanan' ? 'Jatuh tempo berikutnya' : 'Jatuh tempo pelunasan' }}</th>
                        <td>{{ $pratinjau['tempo_berikut'] ?? '-' }}</td>
                    </tr>
                    @if ($pinjaman->jenis === 'bulanan')
                        <tr><th>Sisa cicilan</th><td>{{ $pratinjau['sisa_cicilan'] }} dari {{ $pinjaman->tenor }} bulan</td></tr>
                    @endif
                </table>
                <div class="p-3">
                    <a href="{{ route('admin.pembayaran.index', ['pinjaman' => $pinjaman->id]) }}" class="tb tb-ungu">
                        <i class="bi bi-cash-stack"></i> Catat Pembayaran
                    </a>
                </div>
            @else
                <div class="p-4 text-center text-muted">
                    <i class="bi bi-check-circle-fill text-success" style="font-size:2rem"></i>
                    <div class="mt-2">Pinjaman ini sudah lunas. Tidak ada tagihan lagi.</div>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="panel-dash mb-3" style="height:auto">
    <div class="judul"><span>{{ $pinjaman->jenis === 'bulanan' ? 'Jadwal Cicilan' : 'Tagihan Pelunasan' }}</span></div>
    <div class="table-responsive">
        <table class="table tabel-dash">
            <thead>
                <tr>
                    <th>{{ $pinjaman->jenis === 'bulanan' ? 'Cicilan ke' : 'Tagihan' }}</th>
                    <th>Jatuh Tempo</th><th>Tagihan</th><th>Sudah Dibayar</th><th>Sisa</th><th>Denda</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cicilan as $i => $c)
                    @php
                        $b = $baris[$i] ?? null;
                        $sisa  = $b ? $b['sisa_tagihan'] : max($c->jumlah - $c->dibayar, 0);
                        $denda = $b ? $b['sisa_denda'] : max($c->denda - $c->denda_dibayar, 0);
                        $lunas = $sisa === 0 && $denda === 0;
                        $telat = $b ? $b['terlambat'] : false;
                    @endphp
                    <tr>
                        <td>{{ $pinjaman->jenis === 'bulanan' ? $c->ke : 'Pelunasan' }}</td>
                        <td>{{ $c->jatuh_tempo->format('d/m/Y') }}</td>
                        <td>{{ $rp($c->jumlah) }}</td>
                        <td>{{ $rp($c->dibayar) }}</td>
                        <td>{{ $rp($sisa) }}</td>
                        <td class="{{ $denda > 0 ? 'text-danger' : '' }}">
                            {{ $rp($denda) }}
                            @if ($c->denda_dibayar > 0)
                                <div class="small text-muted">sudah dibayar {{ $rp($c->denda_dibayar) }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($lunas)
                                <span class="pill pill-lunas">Lunas</span>
                            @elseif ($telat)
                                <span class="pill pill-telat">Terlambat</span>
                            @elseif ($sisa === 0)
                                <span class="pill pill-belum">Denda belum lunas</span>
                            @elseif ($c->dibayar > 0)
                                <span class="pill pill-biru">Sebagian</span>
                            @else
                                <span class="pill pill-belum">Belum jatuh tempo</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="small text-muted px-3 pb-3 mb-0">
        Denda {{ $persenDenda }}% per bulan keterlambatan, dihitung dari sisa pokok yang belum dibayar. Angka denda di atas
        adalah perhitungan per hari ini dan terus bertambah selama tagihan belum dibayar.
    </p>
</div>

<div class="panel-dash" style="height:auto">
    <div class="judul"><span>Riwayat Pembayaran</span></div>
    <div class="table-responsive">
        <table class="table tabel-dash">
            <thead>
                <tr><th>Tanggal</th><th>Jumlah</th><th>Untuk Cicilan</th><th>Untuk Denda</th><th>Cara</th><th>Dicatat Oleh</th><th>Keterangan</th></tr>
            </thead>
            <tbody>
                @forelse ($pembayaran as $b)
                    <tr>
                        <td class="text-nowrap">{{ $b->tanggal->format('d/m/Y') }}</td>
                        <td class="fw-semibold">{{ $rp($b->jumlah) }}</td>
                        <td>{{ $rp($b->untuk_tagihan) }}</td>
                        <td>{{ $b->untuk_denda > 0 ? $rp($b->untuk_denda) : '-' }}</td>
                        <td>{{ $sumber[$b->sumber] ?? $b->sumber }}</td>
                        <td>{{ $b->dicatat_oleh_nama }}</td>
                        <td>{{ $b->keterangan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pembayaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
