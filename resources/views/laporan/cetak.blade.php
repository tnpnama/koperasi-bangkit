@extends('laporan.cetak-layout')

@section('title', $laporan['judul'])
@section('orientasi', $laporan['orientasi'])
@section('kelas-kertas', $laporan['orientasi'] === 'landscape' ? 'lebar' : '')

@section('tombol')
    <a class="tombol" href="{{ $unduhUrl }}">Unduh Excel (CSV)</a>
@endsection

@section('content')
    <h1>{{ $laporan['judul'] }}</h1>
    <div class="periode">{{ $laporan['periode'] }}</div>

    @foreach ($laporan['tabel'] as $t)
        @if (! empty($t['judul'])) <h2>{{ $t['judul'] }}</h2> @endif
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
            @foreach ($laporan['catatan'] as $c) <p>{{ $c }}</p> @endforeach
        </div>
    @endif
@endsection