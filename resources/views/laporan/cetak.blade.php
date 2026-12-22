@extends('laporan.cetak-layout')

@section('title', $laporan['judul'])
@section('orientasi', $laporan['orientasi'])
@section('kelas-kertas', $laporan['orientasi'] === 'landscape' ? 'lebar' : '')

@section('jenis-log', $jenis)
@section('periode-log', $laporan['periode'])

@section('tombol')
    <a class="tombol hijau" href="{{ $unduhUrl }}">Unduh Excel (.xlsx)</a>
@endsection

@section('content')
    <h1 class="sunting" data-satu-baris>{{ $laporan['judul'] }}</h1>
    <div class="periode sunting" data-satu-baris>{{ $laporan['periode'] }}</div>

    @foreach ($laporan['tabel'] as $t)
        @if (! empty($t['judul'])) <h2 class="sunting" data-satu-baris>{{ $t['judul'] }}</h2> @endif
        <table>
            <thead>
                <tr>
                    @foreach ($t['kolom'] as [$nama, $tipe])
                        <th class="{{ $tipe === 'rp' ? 'angka' : ($tipe === 'tgl' ? 'tgl' : '') }}">{{ $nama }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($t['baris'] as $b)
                    <tr>
                        @foreach ($t['kolom'] as $i => [$nama, $tipe])
                            <td class="{{ $tipe === 'rp' ? 'angka' : ($tipe === 'tgl' ? 'tgl' : '') }}">{{ \App\Support\Laporan::tampil($b[$i] ?? null, $tipe) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($t['kolom']) }}" style="text-align:center; color:#666">Tidak ada data.</td></tr>
                @endforelse

                @if ($t['jumlah'])
                    <tr class="jumlah">
                        @foreach ($t['kolom'] as $i => [$nama, $tipe])
                            <td class="{{ $tipe === 'rp' ? 'angka' : ($tipe === 'tgl' ? 'tgl' : '') }}">{{ \App\Support\Laporan::tampil($t['jumlah'][$i] ?? null, $tipe) }}</td>
                        @endforeach
                    </tr>
                @endif
            </tbody>
        </table>
    @endforeach

    @if (! empty($laporan['catatan']))
        <div class="catatan">
            @foreach ($laporan['catatan'] as $c) <p class="sunting">{{ $c }}</p> @endforeach
        </div>
    @endif
@endsection