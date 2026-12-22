@extends('laporan.cetak-layout')

@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $namaBulan = config('koperasi.nama_bulan');
    $tglTeks = fn ($t) => $t->day . ' ' . $namaBulan[$t->month] . ' ' . $t->year;
    $nomor = str_pad($p->id, 4, '0', STR_PAD_LEFT) . '/PJM/' . $p->tanggal_cair->year;
    $koperasi = config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa');
@endphp

@section('title', 'Surat Perjanjian Pinjaman ' . $p->nama_anggota)
@section('jenis-log', 'surat-perjanjian')
@section('periode-log', 'Nomor ' . $nomor)

@section('gaya')
<style>
    .pasal { margin: 12px 0 4px; font-weight: 700; text-align: center; }
    .isi p, .isi li { text-align: justify; }
    .isi ol { margin: 4px 0 4px 18px; padding: 0; }
    .data td { border: 0; padding: 1px 6px 1px 0; }
    .layar-saja { background: #fff8e1; border: 1px solid #e6c36a; border-radius: 6px; padding: 8px 12px; margin-bottom: 12px; font-size: 12px; }
    @media print { .layar-saja { display: none; } }
</style>
@endsection

@section('content')
    <h1 class="sunting" data-satu-baris>Surat Perjanjian Pinjaman</h1>
    <div class="periode"><span class="sunting" data-satu-baris>Nomor: {{ $nomor }}</span></div>

    <div class="isi">
        <p class="sunting">Pada hari ini, tanggal <span class="kunci">{{ $tglTeks($p->tanggal_cair) }}</span>, yang bertanda tangan di bawah ini:</p>

        <table class="data">
            <tr><td colspan="3"><strong>Pihak Pertama</strong></td></tr>
            <tr><td>Nama</td><td>:</td><td>{{ config('koperasi.bendahara') ?: '................................' }}</td></tr>
            <tr><td>Jabatan</td><td>:</td><td>Bendahara {{ $koperasi }}</td></tr>
            <tr><td colspan="3" style="padding-top:8px"><strong>Pihak Kedua (Peminjam)</strong></td></tr>
            <tr><td>Nama</td><td>:</td><td>{{ $anggota->nama_lengkap }}</td></tr>
            <tr><td>NIP</td><td>:</td><td>{{ $anggota->nip ?: '-' }}</td></tr>
            <tr><td>Jabatan</td><td>:</td><td>{{ $anggota->jabatan }}</td></tr>
            <tr><td>No. HP</td><td>:</td><td>{{ $anggota->no_hp }}</td></tr>
        </table>

        <p class="sunting" style="margin-top:10px">Kedua pihak sepakat mengadakan perjanjian pinjaman dengan ketentuan sebagai berikut.</p>

        <div class="pasal sunting" data-satu-baris>Pasal 1: Pinjaman</div>
        <table class="data">
            <tr><td>Jenis pinjaman</td><td>:</td><td>{{ $p->labelJenis() }}</td></tr>
            <tr><td>Pokok pinjaman</td><td>:</td><td>{{ $rp($p->nominal) }}</td></tr>
            <tr><td>Jangka waktu</td><td>:</td><td>{{ $p->tenor }} bulan</td></tr>
            <tr><td>Jasa pinjaman</td><td>:</td><td>{{ $persenJasa }}% per bulan dari pokok, total {{ $rp($p->jasa_total) }}</td></tr>
            <tr><td>Total yang dibayar</td><td>:</td><td><strong>{{ $rp($p->total_bayar) }}</strong></td></tr>
            @if ($p->cicilan_per_bulan)
                <tr><td>Cicilan per bulan</td><td>:</td><td>{{ $rp($p->cicilan_per_bulan) }}</td></tr>
            @endif
        </table>

        <div class="pasal sunting" data-satu-baris>Pasal 2: Pembayaran</div>
        <ol>
            <li class="sunting">Pihak Kedua membayar sesuai jadwal pada lampiran surat ini.</li>
            <li class="sunting">Pembayaran dilakukan melalui pemotongan gaji oleh bendahara sekolah, atau secara tunai atau transfer kepada bendahara koperasi.</li>
            <li class="sunting">Pihak Kedua menyetujui skema pemotongan gaji sebagaimana disepakati saat bergabung sebagai anggota koperasi.</li>
        </ol>

        <div class="pasal sunting" data-satu-baris>Pasal 3: Keterlambatan</div>
        <p class="sunting">Pembayaran yang melewati jatuh tempo dikenakan denda sebesar <span class="kunci">{{ $persenDenda }}%</span> per bulan keterlambatan, dan bertambah setiap bulan sampai dilunasi. Pembayaran denda tetap memerlukan persetujuan Pihak Kedua.</p>

        <div class="pasal sunting" data-satu-baris>Pasal 4: Penyelesaian</div>
        <p class="sunting">Hal yang belum diatur dalam surat ini diselesaikan secara musyawarah sesuai ketentuan koperasi.</p>

        <p class="sunting" style="margin-top:10px">Demikian surat perjanjian ini dibuat dan disetujui oleh kedua pihak.</p>
    </div>

    <h2 class="sunting" data-satu-baris>Lampiran: Jadwal Pembayaran</h2>
    <table>
        <thead>
            <tr><th>Cicilan ke</th><th class="tgl">Jatuh Tempo</th><th class="angka">Jumlah</th></tr>
        </thead>
        <tbody>
            @foreach ($cicilan as $c)
                <tr>
                    <td>{{ $c->ke }}</td>
                    <td class="tgl">{{ $c->jatuh_tempo->format('d/m/Y') }}</td>
                    <td class="angka">{{ $rp($c->jumlah) }}</td>
                </tr>
            @endforeach
            <tr class="jumlah"><td colspan="2">Total</td><td class="angka">{{ $rp($cicilan->sum('jumlah')) }}</td></tr>
        </tbody>
    </table>
@endsection

@section('tanda-tangan')
    <div class="ttd">
        <div class="kolom">
            <div class="sunting" data-satu-baris>Pihak Kedua (Peminjam)</div>
            <div class="ruang"></div>
            <span class="garis sunting" data-satu-baris>{{ $anggota->nama_lengkap }}</span>
        </div>
        <div class="kolom">
            <div class="sunting" data-satu-baris>Bendahara</div>
            <div class="ruang"></div>
            <span class="garis sunting" data-satu-baris>{{ config('koperasi.bendahara') ?: '(................................)' }}</span>
        </div>
        <div class="kolom">
            <div class="sunting" data-satu-baris>Mengetahui, Ketua</div>
            <div class="ruang"></div>
            <span class="garis sunting" data-satu-baris>{{ config('koperasi.ketua') ?: '(................................)' }}</span>
        </div>
    </div>
@endsection