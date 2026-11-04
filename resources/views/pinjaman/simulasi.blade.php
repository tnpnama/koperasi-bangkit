@extends('layouts.app')

@section('title', 'Simulasi Pinjaman')
@section('subtitle', 'Hitung perkiraan cicilan dan jasa sebelum mengajukan')

@section('content')
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

<div class="row g-3">
    <div class="col-lg-5">
        <div class="panel-dash" style="height:auto">
            <div class="judul"><span>Data Simulasi</span></div>
            <form method="GET" action="{{ route('anggota.simulasi.index') }}" class="px-3 pb-3">
                @include('pinjaman._isian')
                <button type="submit" class="tb tb-ungu w-100 justify-content-center">
                    <i class="bi bi-calculator"></i> Hitung Simulasi
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        @if ($galat)
            <div class="alert alert-danger">
                @foreach ($galat as $pesan) <div>{{ $pesan }}</div> @endforeach
            </div>
        @endif

        @if (! $hasil)
            <div class="panel-dash" style="height:auto">
                <div class="isi text-center text-muted py-5">
                    <i class="bi bi-calculator" style="font-size:2rem"></i>
                    <div class="mt-2">Isi data di sebelah kiri, lalu klik <strong>Hitung Simulasi</strong>.</div>
                </div>
            </div>
        @else
            <div class="panel-dash mb-3" style="height:auto">
                <div class="judul">
                    <span>Hasil Simulasi Pinjaman {{ ucfirst($hasil['jenis']) }}</span>
                </div>
                <table class="table tabel-dash mb-0">
                    <tr><th style="width:50%">Pokok pinjaman</th><td class="text-end">{{ $rp($hasil['nominal']) }}</td></tr>
                    <tr>
                        <th>Jasa ({{ str_replace('.', ',', config('pinjaman.jasa_persen')) }}% × {{ $hasil['tenor'] }} bulan)</th>
                        <td class="text-end">{{ $rp($hasil['jasa']) }}</td>
                    </tr>
                    <tr><th>Total yang dibayar</th><td class="text-end fw-bold">{{ $rp($hasil['total']) }}</td></tr>
                    @if ($hasil['jenis'] === 'bulanan')
                        <tr><th>Cicilan per bulan</th><td class="text-end fw-bold">{{ $rp($hasil['cicilan']) }}</td></tr>
                        @if ($hasil['terakhir'] !== $hasil['cicilan'])
                            <tr><th>Cicilan terakhir (penyesuaian)</th><td class="text-end">{{ $rp($hasil['terakhir']) }}</td></tr>
                        @endif
                    @else
                        <tr>
                            <th>Cara bayar</th>
                            <td class="text-end">Sekaligus atau dicicil kapan saja, paling lambat {{ $hasil['tenor'] }} bulan setelah pencairan</td>
                        </tr>
                    @endif
                </table>
                <div class="p-3">
                    <a href="{{ route('anggota.ajukan.index', ['jenis' => $hasil['jenis'], 'nominal' => $hasil['nominal'], 'tenor' => $hasil['tenor']]) }}"
                       class="tb tb-biru"><i class="bi bi-journal-plus"></i> Ajukan pinjaman ini</a>
                </div>
            </div>

            @if ($jadwal)
                <div class="panel-dash" style="height:auto">
                    <div class="judul"><span>Perkiraan Jadwal Cicilan</span></div>
                    <div class="table-responsive">
                        <table class="table tabel-dash">
                            <thead><tr><th>Cicilan ke</th><th>Perkiraan jatuh tempo</th><th>Bayar</th><th>Sisa tagihan</th></tr></thead>
                            <tbody>
                                @foreach ($jadwal as $j)
                                    <tr>
                                        <td>{{ $j['ke'] }}</td>
                                        <td>{{ $j['tempo']->format('d/m/Y') }}</td>
                                        <td>{{ $rp($j['bayar']) }}</td>
                                        <td>{{ $rp($j['sisa']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="small text-muted px-3 pb-3 mb-0">
                        Ini hanya perkiraan. Tanggal jatuh tempo sebenarnya dihitung dari tanggal pencairan,
                        dimulai satu bulan sesudahnya.
                    </p>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection