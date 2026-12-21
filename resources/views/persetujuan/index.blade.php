@extends('layouts.app')

@section('title', 'Persetujuan Pinjaman')
@section('subtitle', 'Antrean pengajuan dan riwayat pencairan')

@section('content')
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); $nama = []; @endphp

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif
@if ($errors->any()) <div class="alert alert-danger py-2">{{ $errors->first() }}</div> @endif

<div class="area-penuh tabel-pintar">
    <div class="row g-2">
        @foreach ([['Dalam Antrean', $antrean->count(), 'bi-people', 'var(--oranye)'], ['Total Diminta', $rp($antrean->sum('nominal')), 'bi-cash-coin', 'var(--nila)'], ['Dana Tersedia', $rp(max($dana['tersedia'], 0)), 'bi-bank', 'var(--hijau)']] as [$label, $angka, $ikon, $warna])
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
            <li class="nav-item"><button type="button" class="nav-link active" data-pane="paneAntrean">Antrean <span class="badge text-bg-light"></span></button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-pane="paneRiwayat">Riwayat Dicairkan <span class="badge text-bg-light"></span></button></li>
        </ul>

        <div class="gulung-tabel" id="paneAntrean">
            <table class="table tabel-dash table-hover mb-0">
                <thead><tr>
                    <th>No</th>
                    @include('pinjaman._th', ['k' => 'antre', 'judul' => 'Antrean'])
                    @include('pinjaman._th', ['k' => 'nama', 'judul' => 'Nama'])
                    <th>Jenis</th>
                    @include('pinjaman._th', ['k' => 'nominal', 'judul' => 'Nominal', 'kelas' => 'text-end'])
                    <th>Tenor</th><th>Diperiksa Oleh</th><th class="text-end">Aksi</th>
                </tr></thead>
                <tbody>
                    @foreach ($antrean as $p)
                        @php $cukup = $dana['tersedia'] >= $p->nominal; @endphp
                        <tr data-nama="{{ mb_strtolower($p->nama_anggota) }}" data-jenis="{{ $p->jenis }}" data-antre="{{ $p->nomor_antrean }}" data-nominal="{{ $p->nominal }}">
                            <td class="no"></td>
                            <td>#{{ $p->nomor_antrean }}@if ($loop->first) <span class="pill pill-biru">Giliran</span>@endif</td>
                            <td>{{ $p->nama_anggota }}@if ($p->keterangan) <div class="small text-muted">{{ $p->keterangan }}</div> @endif</td>
                            <td>{{ $p->labelJenis() }}</td>
                            <td class="text-end text-nowrap">{{ $rp($p->nominal) }}@unless ($cukup) <div class="small text-danger">dana belum cukup</div> @endunless</td>
                            <td class="text-nowrap">{{ $p->tenorTeks() }}</td>
                            <td>{{ $p->diproses_admin_nama ?: '-' }}@if ($p->catatan_admin) <div class="small text-muted">{{ $p->catatan_admin }}</div> @endif</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.pengajuan.show', $p) }}" class="btn btn-outline-dark btn-sm py-0">Detail</a>
                                <button type="button" class="btn btn-success btn-sm py-0 btn-setujui" @disabled(! $cukup)
                                        data-url="{{ route('admin.persetujuan.setujui', $p) }}" data-nama="{{ $p->nama_anggota }}"
                                        data-jenis="{{ $p->labelJenis() }}" data-nominal="{{ $rp($p->nominal) }}" data-lewati="{{ implode(', ', $nama) }}">Setujui &amp; Cairkan</button>
                                <button type="button" class="btn btn-outline-danger btn-sm py-0 btn-tolak"
                                        data-url="{{ route('admin.persetujuan.tolak', $p) }}" data-nama="{{ $p->nama_anggota }}">Tolak</button>
                            </td>
                        </tr>
                        @php $nama[] = $p->nama_anggota; @endphp
                    @endforeach
                    <tr class="kosong"><td colspan="8" class="text-center text-muted py-4">Tidak ada pengajuan di antrean.</td></tr>
                </tbody>
            </table>
        </div>

        <div class="gulung-tabel" id="paneRiwayat">
            <table class="table tabel-dash table-hover mb-0">
                <thead><tr>
                    <th>No</th>
                    @include('pinjaman._th', ['k' => 'tgl', 'judul' => 'Tanggal Cair'])
                    @include('pinjaman._th', ['k' => 'nama', 'judul' => 'Nama'])
                    <th>Jenis</th>
                    @include('pinjaman._th', ['k' => 'nominal', 'judul' => 'Nominal', 'kelas' => 'text-end'])
                    <th>Disetujui Oleh</th><th class="text-end">Aksi</th>
                </tr></thead>
                <tbody>
                    @foreach ($riwayat as $p)
                        <tr data-nama="{{ mb_strtolower($p->nama_anggota) }}" data-jenis="{{ $p->jenis }}" data-tgl="{{ $p->tanggal_cair->format('Y-m-d') }}" data-nominal="{{ $p->nominal }}">
                            <td class="no"></td>
                            <td>{{ $p->tanggal_cair->format('d/m/Y') }}</td>
                            <td>{{ $p->nama_anggota }}@if ($p->pengajuan?->alasan_prioritas) <span class="pill pill-belum" title="{{ $p->pengajuan->alasan_prioritas }}">Didahulukan</span>@endif</td>
                            <td>{{ $p->labelJenis() }}</td>
                            <td class="text-end text-nowrap">{{ $rp($p->nominal) }}</td>
                            <td>{{ $p->pengajuan?->diproses_superadmin_nama ?: '-' }}</td>
                            <td class="text-end"><a href="{{ route('admin.pinjaman.show', $p) }}" class="btn btn-dark btn-sm py-0">Detail</a></td>
                        </tr>
                    @endforeach
                    <tr class="kosong"><td colspan="7" class="text-center text-muted py-4">Tidak ada data.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('persetujuan._modal')
@include('pinjaman._tabel')
@endsection
