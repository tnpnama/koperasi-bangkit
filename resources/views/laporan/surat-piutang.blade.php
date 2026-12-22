@extends('laporan.cetak-layout')

@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $namaBulan = config('koperasi.nama_bulan');
    $tglTeks = fn ($t) => $t->day . ' ' . $namaBulan[$t->month] . ' ' . $t->year;
    $nomor = str_pad($p->id, 4, '0', STR_PAD_LEFT) . '/PTG/' . $hari->year;
@endphp

@section('title', 'Surat Piutang ' . $p->nama_anggota)
@section('jenis-log', 'surat-piutang')
@section('periode-log', 'Nomor ' . $nomor)

@section('content')
    <h1 class="sunting" data-satu-baris>Surat Keterangan Piutang</h1>
    <div class="periode"><span class="sunting" data-satu-baris>Nomor: {{ $nomor }}</span> &nbsp;|&nbsp; Per {{ $tglTeks($hari) }}</div>

    <p class="sunting">Koperasi menerangkan bahwa anggota berikut memiliki pinjaman dengan rincian:</p>

    <table style="width:auto; border:0">
        @foreach ([
            ['Nama', $anggota->nama_lengkap],
            ['NIP', $anggota->nip ?: '-'],
            ['Jenis pinjaman', $p->labelJenis()],
            ['Tanggal pencairan', $tglTeks($p->tanggal_cair)],
            ['Pokok pinjaman', $rp($p->nominal)],
            ['Total yang harus dibayar', $rp($p->total_bayar)],
            ['Status', $p->status === 'lunas' ? 'Lunas' : 'Belum lunas'],
        ] as [$k, $v])
            <tr><td style="border:0; padding:1px 8px 1px 0">{{ $k }}</td><td style="border:0; padding:1px 4px">:</td><td style="border:0; padding:1px 0"><strong>{{ $v }}</strong></td></tr>
        @endforeach
    </table>

    <h2 class="sunting" data-satu-baris>Rincian Tagihan</h2>
    <table>
        <thead>
            <tr>
                <th>Ke</th><th class="tgl">Jatuh Tempo</th><th class="angka">Tagihan</th><th class="angka">Dibayar</th>
                <th class="angka">Sisa</th><th class="angka">Denda</th><th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($cicilan as $i => $c)
                @php $b = $ringkas['baris'][$i]; @endphp
                <tr>
                    <td>{{ $c->ke }}</td>
                    <td class="tgl">{{ $c->jatuh_tempo->format('d/m/Y') }}</td>
                    <td class="angka">{{ $rp($c->jumlah) }}</td>
                    <td class="angka">{{ $rp($c->dibayar) }}</td>
                    <td class="angka">{{ $rp($b['sisa_tagihan']) }}</td>
                    <td class="angka">{{ $rp($b['sisa_denda']) }}</td>
                    <td>{{ $b['lunas'] ? 'Lunas' : ($b['terlambat'] ? 'Terlambat' : 'Belum jatuh tempo') }}</td>
                </tr>
            @endforeach
            <tr class="jumlah">
                <td colspan="2">Total</td>
                <td class="angka">{{ $rp($cicilan->sum('jumlah')) }}</td>
                <td class="angka">{{ $rp($cicilan->sum('dibayar')) }}</td>
                <td class="angka">{{ $rp($ringkas['tagihan']) }}</td>
                <td class="angka">{{ $rp($ringkas['denda']) }}</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <p><strong>Sisa kewajiban per {{ $tglTeks($hari) }}: {{ $rp($ringkas['total']) }}</strong>
        (sisa tagihan {{ $rp($ringkas['tagihan']) }} ditambah denda {{ $rp($ringkas['denda']) }}).</p>

    <h2 class="sunting" data-satu-baris>Riwayat Pembayaran</h2>
    <table>
        <thead>
            <tr><th class="tgl">Tanggal</th><th class="angka">Jumlah</th><th>Cara</th><th>Keterangan</th></tr>
        </thead>
        <tbody>
            @forelse ($pembayaran as $b)
                <tr>
                    <td class="tgl">{{ $b->tanggal->format('d/m/Y') }}</td>
                    <td class="angka">{{ $rp($b->jumlah) }}</td>
                    <td>{{ \App\Support\Penagihan::SUMBER[$b->sumber] ?? $b->sumber }}</td>
                    <td>{{ $b->keterangan }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align:center; color:#666">Belum ada pembayaran.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="catatan"><p class="sunting">Denda dihitung per tanggal cetak dan dapat bertambah selama tagihan belum dilunasi.</p></div>
@endsection