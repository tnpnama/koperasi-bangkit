@extends('layouts.app')

@section('title', 'Ekspor Laporan')
@section('subtitle', 'Cetak atau unduh laporan koperasi')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $namaBulan = config('koperasi.nama_bulan');

    // [judul, keterangan, rute, perlu bulan?, perlu tahun?]
    $laporan = [
        ['Neraca', 'Aktiva dan pasiva koperasi pada akhir bulan yang dipilih.', 'admin.laporan.neraca', true, true],
        ['Buku Kas', 'Uang masuk dan keluar dalam satu bulan, lengkap dengan saldo.', 'admin.laporan.buku-kas', true, true],
        ['Simpanan Anggota', 'Saldo Pokok, Wajib, SHR, dan Simpanan Lainnya semua anggota.', 'admin.laporan.simpanan', false, false],
        ['Piutang Pinjaman', 'Pinjaman yang masih aktif beserta sisa tagihan dan denda.', 'admin.laporan.piutang', false, false],
        ['SHU Tahunan', 'Pembagian SHU per anggota untuk RAT.', 'admin.laporan.shu', false, true],
    ];
@endphp
<style>
    .kartu-lap { background: #fff; border: 1px solid var(--garis); border-radius: 14px; padding: 16px; height: 100%; display: flex; flex-direction: column; }
    .kartu-lap h3 { font-size: 17px; font-weight: 700; margin: 0 0 4px; }
    .kartu-lap p { font-size: 13px; color: #666; flex-grow: 1; }
</style>

<div class="alert alert-info py-2">
    <i class="bi bi-info-circle"></i>
    <strong>Cetak / PDF</strong> membuka laporan yang rapi dengan kop dan tanda tangan. Di jendela cetak pilih "Simpan sebagai PDF" untuk membuat file PDF.
    <strong>Excel</strong> mengunduh file CSV yang bisa dibuka di Microsoft Excel.
    Semua laporan ini berisi data anggota dan hanya bisa dibuka oleh pengurus.
</div>

<div class="row g-3 mb-4">
    @foreach ($laporan as [$judul, $ket, $rute, $perluBulan, $perluTahun])
        <div class="col-md-6 col-xl-4">
            <form method="GET" action="{{ route($rute) }}" class="kartu-lap">
                <h3>{{ $judul }}</h3>
                <p>{{ $ket }}</p>

                @if ($perluBulan || $perluTahun)
                    <div class="d-flex gap-2 mb-3">
                        @if ($perluBulan)
                            <select name="bulan" class="form-select form-select-sm" aria-label="Bulan">
                                @foreach ($namaBulan as $n => $nama)
                                    <option value="{{ $n }}" @selected($n === $bulan)>{{ $nama }}</option>
                                @endforeach
                            </select>
                        @endif
                        <select name="tahun" class="form-select form-select-sm" aria-label="Tahun">
                            @foreach ($daftarTahun as $t)
                                <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="d-flex gap-2">
                    <button type="submit" class="tb tb-ungu"><i class="bi bi-printer"></i> Cetak / PDF</button>
                    <button type="submit" name="format" value="csv" class="btn btn-outline-success"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</button>
                </div>
            </form>
        </div>
    @endforeach
</div>

{{-- Surat per pinjaman --}}
<div class="panel-dash mb-3" style="height:auto">
    <div class="judul">
        <span>Surat Pinjaman</span>
        <form method="GET" action="{{ route('admin.laporan.index') }}" class="d-flex gap-2">
            <div class="input-group input-group-sm" style="width:260px">
                <input type="search" name="cari" value="{{ $cari }}" class="form-control" placeholder="Cari nama peminjam..." autocomplete="off">
                <button type="submit" class="btn btn-outline-secondary" title="Cari"><i class="bi bi-search"></i></button>
            </div>
            @if ($cari !== '') <a href="{{ route('admin.laporan.index') }}" class="btn btn-sm btn-outline-dark">Reset</a> @endif
        </form>
    </div>
    <div class="px-3 pb-2 small text-muted">
        <strong>Surat Perjanjian</strong> berisi ketentuan pinjaman dan jadwal cicilan, untuk ditandatangani peminjam, Bendahara, dan Ketua.
        <strong>Surat Piutang</strong> berisi sisa kewajiban per hari ini. Menampilkan 30 pinjaman terbaru.
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:14px">
            <thead class="table-light">
                <tr><th>Peminjam</th><th>Jenis</th><th class="text-end">Pokok</th><th>Tgl Cair</th><th>Status</th><th>Surat</th></tr>
            </thead>
            <tbody>
                @forelse ($pinjaman as $p)
                    <tr>
                        <td>{{ $p->nama_anggota }}</td>
                        <td>{{ $p->labelJenis() }}</td>
                        <td class="text-end">{{ $rp($p->nominal) }}</td>
                        <td>{{ $p->tanggal_cair->format('d/m/Y') }}</td>
                        <td>{{ $p->status === 'lunas' ? 'Lunas' : 'Aktif' }}</td>
                        <td class="text-nowrap">
                            <a href="{{ route('admin.laporan.surat', [$p, 'perjanjian']) }}" class="btn btn-sm btn-outline-dark" target="_blank">Perjanjian</a>
                            <a href="{{ route('admin.laporan.surat', [$p, 'piutang']) }}" class="btn btn-sm btn-outline-dark" target="_blank">Piutang</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">
                        {{ $cari !== '' ? 'Tidak ada pinjaman yang cocok dengan "' . $cari . '".' : 'Belum ada pinjaman yang dicairkan.' }}
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection