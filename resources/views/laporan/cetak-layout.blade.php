<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa') }}</title>
    <style>
        @page { size: A4 @yield('orientasi', 'portrait'); margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; color: #111; background: #eceef3; margin: 0; font-size: 13px; line-height: 1.45; }

        /* Bilah tombol (tidak ikut tercetak) */
        .bilah { position: sticky; top: 0; background: #2f2145; color: #fff; padding: 10px 16px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; z-index: 5; }
        .bilah .tombol { background: #fff; color: #2f2145; border: 0; border-radius: 6px; padding: 7px 14px; font-weight: 600; text-decoration: none; cursor: pointer; font-size: 13px; }
        .bilah .tombol.utama { background: #e6b83c; }
        .bilah .tip { font-size: 12px; opacity: .85; margin-left: auto; }

        .kertas { background: #fff; max-width: 210mm; margin: 14px auto; padding: 14mm; box-shadow: 0 1px 6px #0002; }
        .kertas.lebar { max-width: 297mm; }

        .kop { display: flex; align-items: center; gap: 14px; border-bottom: 3px double #111; padding-bottom: 10px; margin-bottom: 14px; }
        .kop img { height: 64px; }
        .kop .nama { font-size: 18px; font-weight: 700; text-transform: uppercase; }
        .kop .sekolah { font-size: 13px; }

        h1 { font-size: 17px; text-align: center; margin: 4px 0 2px; text-transform: uppercase; }
        .periode { text-align: center; margin-bottom: 14px; color: #333; }
        h2 { font-size: 14px; margin: 16px 0 6px; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #555; padding: 4px 7px; vertical-align: top; }
        th { background: #e9e9f1; text-align: left; }
        td.angka, th.angka { text-align: right; white-space: nowrap; }
        td.tgl, th.tgl { text-align: center; white-space: nowrap; }
        tr.jumlah td { font-weight: 700; background: #f4f4f8; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }

        .catatan { font-size: 12px; color: #333; margin-top: 8px; }
        .catatan p { margin: 2px 0; }

        .ttd { display: flex; justify-content: space-around; gap: 20px; margin-top: 34px; page-break-inside: avoid; text-align: center; }
        .ttd .kolom { flex: 1; }
        .ttd .ruang { height: 70px; }
        .ttd .garis { display: inline-block; min-width: 170px; border-top: 1px solid #111; padding-top: 3px; font-weight: 600; }
        .jejak { margin-top: 20px; font-size: 11px; color: #666; }

        @media print {
            body { background: #fff; }
            .bilah { display: none; }
            .kertas { box-shadow: none; margin: 0; padding: 0; max-width: none; }
        }
    </style>
    @yield('gaya')
</head>
<body>
    <div class="bilah">
        <button type="button" class="tombol utama" onclick="window.print()">Cetak / Simpan PDF</button>
        @yield('tombol')
        <a class="tombol" href="{{ route('admin.laporan.index') }}">Kembali</a>
        <span class="tip">Di jendela cetak, pilih "Simpan sebagai PDF" pada pilihan printer untuk membuat file PDF.</span>
    </div>

    <div class="kertas @yield('kelas-kertas')">
        <div class="kop">
            @if (file_exists(public_path('images/logo.png')))
                <img src="{{ asset('images/logo.png') }}" alt="Logo">
            @endif
            <div>
                <div class="nama">{{ config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa') }}</div>
                <div class="sekolah">{{ config('koperasi.sekolah', 'SMKN 1 Rajadesa') }}</div>
            </div>
        </div>

        @yield('content')

        @hasSection('tanda-tangan')
            @yield('tanda-tangan')
        @else
            @include('laporan._tanda-tangan', ['kolom' => ['Bendahara', 'Ketua']])
        @endif

        <div class="jejak">Dicetak pada {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->nama_lengkap }}.</div>
    </div>
</body>
</html>