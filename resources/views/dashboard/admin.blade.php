@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', 'Selamat datang, ' . auth()->user()->nama_lengkap)

@section('content')
@php
    $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
@endphp
<style>
    /* ---------- Kartu angka ---------- */
    .dash .tgl-dash { font-size: 13px; color: #666; margin-bottom: 14px; }
    .kpi { position: relative; height: 100%; background: #fff; border: 1px solid var(--garis); border-left: 6px solid var(--c); border-radius: 16px; padding: 16px 18px; cursor: default; user-select: none; -webkit-user-select: none; }
    .kpi:focus-visible, .baris-rin:focus-visible, .akt:focus-visible { outline: 3px solid rgba(109, 63, 128, .55); outline-offset: 2px; }
    .kpi.terbuka { box-shadow: 0 0 0 2px var(--c); }
    .kpi-ikon { position: absolute; top: 14px; right: 14px; width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; color: var(--c); background: #f0eef6; background: color-mix(in srgb, var(--c) 14%, #fff); }
    .kpi-label { font-size: 14px; color: #444; padding-right: 52px; }
    .kpi-angka { font-size: 1.9rem; font-weight: 800; line-height: 1.25; font-variant-numeric: tabular-nums; }
    .kpi-ket { font-size: 13px; color: #666; }
    .kpi-ket.merah { color: #d03a3a; font-weight: 600; }

    /* ---------- Panel dan tabel ---------- */
    .dash .panel-dash .judul small { display: block; font-size: 12px; font-weight: 400; color: #777; margin-top: 1px; }
    .dash .tabel-dash thead th { font-size: 12px; text-transform: uppercase; letter-spacing: .4px; font-weight: 600; color: #666; background: #fafafe; }
    .dash .tabel-dash td.angka, .dash .tabel-dash th.angka { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .dash .tabel-dash .pill { white-space: nowrap; }
    .baris-rin { cursor: default; }
    .baris-rin.terbuka > td { background: #f3f0fa; }
    .btn-mini { padding: 2px 10px; font-size: 13px; }
    .chip { display: inline-block; font-size: 12px; font-weight: 600; padding: 2px 9px; border-radius: 999px; vertical-align: middle; margin-left: 6px; }
    .chip-oranye { background: #fdeccf; color: #b87408; }
    .chip-merah { background: #fbdada; color: #c93030; }
    .kosong-dash { text-align: center; color: #666; padding: 28px 16px; font-size: 14px; }
    .kosong-dash i { display: block; font-size: 1.8rem; color: #3ea56b; margin-bottom: 4px; }
    .panel-kaki { padding: 10px 16px; border-top: 1px solid var(--garis); font-size: 13px; color: #555; background: #fafafe; }
    .panel-kaki a { color: var(--ungu); font-weight: 600; text-decoration: none; }

    /* ---------- Grafik dan aktivitas ---------- */
    .panel-kolom { display: flex; flex-direction: column; }
    .wadah-grafik { position: relative; flex: 1 1 auto; min-height: 270px; }
    .wadah-grafik .kanvas { position: absolute; inset: 4px 16px 16px; }
    .daftar-akt { list-style: none; margin: 0; padding: 0 8px 8px; }
    .akt { display: flex; align-items: center; gap: 12px; padding: 9px 10px; border-radius: 12px; cursor: default; user-select: none; -webkit-user-select: none; }
    .akt.terbuka { background: #f3f0fa; }
    .akt-ikon { flex: none; width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
    .akt-ikon.masuk { background: #d6f0e0; color: #1e9e4a; }
    .akt-ikon.keluar { background: #fbdada; color: #d03a3a; }
    .akt-teks { flex: 1 1 auto; min-width: 0; line-height: 1.25; }
    .akt-judul { font-size: 14px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .akt-sub { font-size: 12px; color: #777; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .akt-jumlah { flex: none; font-size: 14px; font-weight: 700; font-variant-numeric: tabular-nums; }
    .akt-jumlah.masuk { color: #1e9e4a; }
    .akt-jumlah.keluar { color: #d03a3a; }

    /* ---------- Jendela rincian (dipindah ke <body> oleh skrip, jadi tidak di bawah .dash) ---------- */
    .rincian { position: absolute; z-index: 1010; background: #fff; border: 1px solid var(--garis); border-radius: 14px; box-shadow: 0 14px 36px rgba(20, 20, 60, .18); padding: 14px 16px; font-size: 14px; color: #111; max-width: calc(100vw - 16px); }
    .rincian:focus { outline: none; }
    .rin-judul { font-weight: 700; font-size: 15px; }
    .rin-subjudul { font-size: 12px; color: #777; margin-bottom: 6px; }
    .rin-besar { font-size: 1.5rem; font-weight: 800; line-height: 1.2; margin: 2px 0 2px; font-variant-numeric: tabular-nums; }
    .rin-catatan { font-size: 12px; color: #777; margin-bottom: 6px; }
    .rin-sub { font-size: 11px; text-transform: uppercase; letter-spacing: .6px; color: #888; font-weight: 600; margin: 10px 0 2px; }
    .rin-daftar { margin: 0; }
    .rin-daftar > div { display: flex; justify-content: space-between; gap: 16px; padding: 5px 0; border-bottom: 1px dashed #e8e6f0; }
    .rin-daftar > div:last-child { border-bottom: 0; }
    .rin-daftar dt { font-weight: 400; color: #555; }
    .rin-daftar dd { margin: 0; font-weight: 600; text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .rin-daftar .total { border-top: 1px solid #cfcde0; border-bottom: 0; margin-top: 4px; padding-top: 8px; }
    .rin-daftar .total dt { color: #111; font-weight: 600; }
    .rin-hijau { color: #1e9e4a; }
    .rin-merah { color: #d03a3a; }
    .rin-peringatan { margin-top: 8px; padding: 8px 10px; border-radius: 10px; background: #fbdada; color: #a32525; font-size: 13px; }
    .rin-tautan { display: inline-block; margin: 10px 14px 0 0; font-size: 13px; color: var(--ungu); text-decoration: none; font-weight: 600; }
    .rin-tautan:hover { text-decoration: underline; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="dash">
    <div class="tgl-dash">{{ $tanggal }}</div>

    {{-- ===== Baris 1: kartu angka (klik untuk rincian) ===== --}}
    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi" style="--c: var(--nila)" data-rincian="rin-anggota" tabindex="0" role="button" aria-expanded="false" aria-controls="rin-anggota">
                <span class="kpi-ikon"><i class="bi bi-people-fill"></i></span>
                <div class="kpi-label">Total Anggota</div>
                <div class="kpi-angka">{{ $totalAnggota }}</div>
                <div class="kpi-ket">{{ $tidakAktif }} tidak aktif</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi" style="--c: var(--hijau)" data-rincian="rin-simpanan" tabindex="0" role="button" aria-expanded="false" aria-controls="rin-simpanan">
                <span class="kpi-ikon"><i class="bi bi-coin"></i></span>
                <div class="kpi-label">Total Simpanan</div>
                <div class="kpi-angka">{{ $ringkasSimpanan }}</div>
                <div class="kpi-ket">Semua anggota</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi" style="--c: var(--ungu)" data-rincian="rin-pinjaman" tabindex="0" role="button" aria-expanded="false" aria-controls="rin-pinjaman">
                <span class="kpi-ikon"><i class="bi bi-cash-stack"></i></span>
                <div class="kpi-label">Sisa Pinjaman Beredar</div>
                <div class="kpi-angka">{{ $ringkasPinjaman }}</div>
                <div class="kpi-ket">Tagihan belum dibayar</div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi" style="--c: var(--oranye)" data-rincian="rin-dana" tabindex="0" role="button" aria-expanded="false" aria-controls="rin-dana">
                <span class="kpi-ikon"><i class="bi bi-safe2-fill"></i></span>
                <div class="kpi-label">Dana Tersedia</div>
                <div class="kpi-angka">{{ $ringkasDana }}</div>
                @if ($dana['tersedia'] < 0)
                    <div class="kpi-ket merah">Dana tidak mencukupi</div>
                @else
                    <div class="kpi-ket">Siap dipinjamkan</div>
                @endif
            </div>
        </div>
    </div>

    {{-- ===== Baris 2: perlu tindakan + cicilan ===== --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            @if ($super)
                <div class="panel-dash">
                    <div class="judul">
                        <span>Menunggu Persetujuan @if ($jumlahMenunggu > 0)<span class="chip chip-oranye">{{ $jumlahMenunggu }}</span>@endif</span>
                        <a href="{{ route('admin.persetujuan.index') }}">Lihat Semua →</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table tabel-dash">
                            <thead><tr><th>Nama</th><th>Jenis</th><th class="angka">Nominal</th><th>Aksi</th></tr></thead>
                            <tbody>
                                @forelse ($menunggu as $p)
                                    <tr>
                                        <td><a href="{{ route('admin.pengajuan.show', $p) }}" class="text-decoration-none">{{ $p->nama_anggota }}</a></td>
                                        <td>{{ $p->labelJenis() }}</td>
                                        <td class="angka">{{ $rp($p->nominal) }}</td>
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
                                    <tr><td colspan="4" class="p-0"><div class="kosong-dash"><i class="bi bi-check-circle"></i>Tidak ada pengajuan yang menunggu.</div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($jumlahMenunggu > $menunggu->count())
                        <div class="panel-kaki">dan {{ $jumlahMenunggu - $menunggu->count() }} pengajuan lainnya · <a href="{{ route('admin.persetujuan.index') }}">Lihat semua</a></div>
                    @endif
                </div>
            @else
                <div class="panel-dash">
                    <div class="judul">
                        <span>Pengajuan Pinjaman @if ($perluDitinjau > 0)<span class="chip chip-oranye">{{ $perluDitinjau }} perlu ditinjau</span>@endif</span>
                        <a href="{{ route('admin.pengajuan.index') }}">Lihat Semua →</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table tabel-dash">
                            <thead><tr><th>Nama</th><th>Jenis</th><th class="angka">Nominal</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse ($pengajuanAdmin as $p)
                                    <tr>
                                        <td><a href="{{ route('admin.pengajuan.show', $p) }}" class="text-decoration-none">{{ $p->nama_anggota }}</a></td>
                                        <td>{{ $p->labelJenis() }}</td>
                                        <td class="angka">{{ $rp($p->nominal) }}</td>
                                        <td><span class="pill {{ $p->kelasPill() }}">{{ $p->labelStatus() }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="p-0"><div class="kosong-dash"><i class="bi bi-inbox"></i>Belum ada pengajuan.</div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-6">
            <div class="panel-dash">
                <div class="judul">
                    <span>
                        Cicilan Jatuh Tempo
                        @if ($jumlahTelat > 0)<span class="chip chip-merah">{{ $jumlahTelat }} terlambat · {{ $rp($nominalTunggakan) }}</span>@endif
                        <small>Belum lunas, sampai akhir {{ $namaBulanIni }}</small>
                    </span>
                    <a href="{{ route('admin.pinjaman.index') }}">Lihat Semua →</a>
                </div>
                <div class="table-responsive">
                    <table class="table tabel-dash">
                        <thead><tr><th>Nama</th><th>Jatuh Tempo</th><th class="angka">Sisa</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($barisCicilan as $b)
                                <tr class="baris-rin" data-rincian="rin-cic-{{ $b['id'] }}" tabindex="0" aria-expanded="false" aria-controls="rin-cic-{{ $b['id'] }}">
                                    <td><a href="{{ route('admin.pinjaman.show', $b['pinjaman_id']) }}" class="text-decoration-none">{{ $b['nama'] }}</a></td>
                                    <td>{{ $b['jatuh_tempo'] }}</td>
                                    <td class="angka">{{ $rp($b['sisa']) }}</td>
                                    <td><span class="pill {{ $b['kelas'] }}">{{ $b['status'] }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="p-0"><div class="kosong-dash"><i class="bi bi-check-circle"></i>Tidak ada tagihan tertunggak. Semua beres.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($totalDaftarCicilan > count($barisCicilan))
                    <div class="panel-kaki">dan {{ $totalDaftarCicilan - count($barisCicilan) }} cicilan lainnya · <a href="{{ route('admin.pinjaman.index') }}">Lihat semua</a></div>
                @endif
            </div>
        </div>
    </div>

    {{-- ===== Baris 3: grafik + aktivitas terbaru ===== --}}
    <div class="row g-3 mb-2">
        <div class="col-lg-7">
            <div class="panel-dash panel-kolom">
                <div class="judul"><span>Tren 6 Bulan Terakhir<small>Simpanan masuk dan cicilan diterima per bulan</small></span></div>
                @if ($grafikAdaData)
                    <div class="wadah-grafik">
                        <div class="kanvas">
                            <canvas id="grafikTren" role="img" aria-label="Grafik batang simpanan masuk dan cicilan diterima selama 6 bulan terakhir"></canvas>
                        </div>
                    </div>
                @else
                    <div class="kosong-dash"><i class="bi bi-bar-chart text-secondary"></i>Belum ada data simpanan atau pembayaran dalam 6 bulan terakhir.</div>
                @endif
            </div>
        </div>
        <div class="col-lg-5">
            <div class="panel-dash">
                <div class="judul"><span>Aktivitas Terbaru</span><a href="{{ route('admin.neraca.riwayat') }}">Lihat Semua →</a></div>
                @if (count($aktivitas) === 0)
                    <div class="kosong-dash"><i class="bi bi-journal-text text-secondary"></i>Belum ada aktivitas keuangan.</div>
                @else
                    <ul class="daftar-akt">
                        @foreach ($aktivitas as $i => $a)
                            <li class="akt" data-rincian="rin-akt-{{ $i }}" tabindex="0" role="button" aria-expanded="false" aria-controls="rin-akt-{{ $i }}">
                                <span class="akt-ikon {{ $a['arah'] }}"><i class="bi {{ $a['arah'] === 'masuk' ? 'bi-arrow-down-left' : 'bi-arrow-up-right' }}"></i></span>
                                <div class="akt-teks">
                                    <div class="akt-judul">{{ $a['judul'] }}</div>
                                    <div class="akt-sub">{{ $a['nama'] }} · {{ $a['waktu'] }}</div>
                                </div>
                                <div class="akt-jumlah {{ $a['arah'] }}">{{ $a['arah'] === 'masuk' ? '+' : '-' }}{{ $rp($a['jumlah']) }}</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     Jendela rincian. Skrip di bawah memindahkan semuanya ke <body>
     dan menampilkannya tepat di bawah kartu / baris yang diklik.
     ===================================================================== --}}

<div class="rincian" id="rin-anggota" hidden tabindex="-1" role="dialog" aria-label="Rincian anggota">
    <div class="rin-judul">Rincian Anggota</div>
    <dl class="rin-daftar mt-1">
        <div><dt>Anggota aktif</dt><dd>{{ $aktifAnggota }}</dd></div>
        <div><dt>Anggota nonaktif</dt><dd>{{ $tidakAktif }}</dd></div>
        <div class="total"><dt>Total anggota</dt><dd>{{ $totalAnggota }}</dd></div>
    </dl>
    <div class="rin-sub">Peran</div>
    <dl class="rin-daftar">
        <div><dt>Anggota biasa</dt><dd>{{ $totalAnggota - $jumlahAdmin }}</dd></div>
        <div><dt>Admin (sudah termasuk di total)</dt><dd>{{ $jumlahAdmin }}</dd></div>
        <div><dt>SuperAdmin (di luar total)</dt><dd>{{ $jumlahSuperadmin }}</dd></div>
    </dl>
    <div class="rin-sub">Lainnya</div>
    <dl class="rin-daftar">
        <div><dt>Punya pinjaman aktif</dt><dd>{{ $punyaPinjaman }}</dd></div>
        <div><dt>Bergabung bulan ini</dt><dd>{{ $baruBulanIni }}</dd></div>
    </dl>
    <a class="rin-tautan" href="{{ route('admin.anggota.index') }}">Kelola data anggota →</a>
</div>

<div class="rincian" id="rin-simpanan" hidden tabindex="-1" role="dialog" aria-label="Rincian simpanan">
    <div class="rin-judul">Total Simpanan</div>
    <div class="rin-besar">{{ $rp($totalSimpanan) }}</div>
    <div class="rin-catatan">Saldo semua anggota setelah dikurangi penarikan</div>
    <div class="rin-sub">Per jenis simpanan</div>
    <dl class="rin-daftar">
        @foreach ($perJenis as $jenis => $nilai)
            <div><dt>{{ $labelJenis[$jenis] ?? ucfirst($jenis) }}</dt><dd>{{ $rp($nilai) }}</dd></div>
        @endforeach
    </dl>
    <div class="rin-sub">Bulan ini ({{ $namaBulanIni }})</div>
    <dl class="rin-daftar">
        <div><dt>Simpanan masuk</dt><dd class="rin-hijau">+{{ $rp($masukBulanIni) }}</dd></div>
        <div><dt>Penarikan</dt><dd class="rin-merah">-{{ $rp($tarikBulanIni) }}</dd></div>
        <div><dt>Rata-rata per anggota</dt><dd>{{ $rp($rataSimpanan) }}</dd></div>
    </dl>
    <a class="rin-tautan" href="{{ route('admin.simpanan-data.index') }}">Lihat data simpanan →</a>
</div>

<div class="rincian" id="rin-pinjaman" hidden tabindex="-1" role="dialog" aria-label="Rincian pinjaman beredar">
    <div class="rin-judul">Sisa Pinjaman Beredar</div>
    <div class="rin-besar">{{ $rp($pinjamanAktif) }}</div>
    <div class="rin-catatan">Pokok + jasa yang belum dibayar anggota</div>
    <dl class="rin-daftar">
        <div><dt>Pinjaman aktif</dt><dd>{{ $jumlahPinjamanAktif }} pinjaman</dd></div>
        <div><dt>Jumlah peminjam</dt><dd>{{ $punyaPinjaman }} anggota</dd></div>
    </dl>
    <div class="rin-sub">Tagihan</div>
    <dl class="rin-daftar">
        <div><dt>Total tagihan</dt><dd>{{ $rp($totalTagihan) }}</dd></div>
        <div><dt>Sudah dibayar</dt><dd class="rin-hijau">-{{ $rp($totalDibayar) }}</dd></div>
        <div class="total"><dt>Sisa tagihan</dt><dd>{{ $rp($pinjamanAktif) }}</dd></div>
    </dl>
    <div class="rin-sub">Tunggakan</div>
    <dl class="rin-daftar">
        <div>
            <dt>Cicilan terlambat</dt>
            <dd class="{{ $jumlahTelat > 0 ? 'rin-merah' : '' }}">{{ $jumlahTelat }} cicilan ({{ $rp($nominalTunggakan) }})</dd>
        </div>
    </dl>
    <a class="rin-tautan" href="{{ route('admin.pinjaman.index') }}">Lihat data pinjaman →</a>
</div>

<div class="rincian" id="rin-dana" hidden tabindex="-1" role="dialog" aria-label="Rincian dana tersedia">
    <div class="rin-judul">Dana Tersedia</div>
    <div class="rin-besar {{ $dana['tersedia'] < 0 ? 'rin-merah' : '' }}">{{ $rp($dana['tersedia']) }}</div>
    <div class="rin-catatan">Dana yang bisa dipinjamkan saat ini</div>
    <dl class="rin-daftar">
        <div><dt>Simpanan anggota</dt><dd class="rin-hijau">+{{ $rp($dana['simpanan']) }}</dd></div>
        <div><dt>Modal awal</dt><dd class="rin-hijau">+{{ $rp($dana['modal']) }}</dd></div>
        <div><dt>Pembayaran pinjaman masuk</dt><dd class="rin-hijau">+{{ $rp($dana['pembayaran']) }}</dd></div>
        <div><dt>Pinjaman sudah dicairkan</dt><dd class="rin-merah">-{{ $rp($dana['dicairkan']) }}</dd></div>
        <div><dt>Disetujui, belum dicairkan</dt><dd class="rin-merah">-{{ $rp($dana['dicadangkan']) }}</dd></div>
        <div class="total"><dt>Dana tersedia</dt><dd class="{{ $dana['tersedia'] < 0 ? 'rin-merah' : '' }}">{{ $rp($dana['tersedia']) }}</dd></div>
    </dl>
    @if ($dana['tersedia'] < 0)
        <div class="rin-peringatan">Dana kurang dari kebutuhan. Pengajuan baru tidak bisa disetujui sampai dana mencukupi.</div>
    @endif
    <a class="rin-tautan" href="{{ route('admin.neraca.index') }}">Lihat neraca →</a>
    <a class="rin-tautan" href="{{ route('admin.neraca.riwayat') }}">Riwayat kas →</a>
</div>

@foreach ($barisCicilan as $b)
    <div class="rincian" id="rin-cic-{{ $b['id'] }}" hidden tabindex="-1" role="dialog" aria-label="Rincian cicilan {{ $b['nama'] }}">
        <div class="rin-judul">{{ $b['nama'] }}</div>
        <div class="rin-subjudul">Pinjaman {{ $b['jenis'] }} · cicilan ke-{{ $b['ke'] }}@if ($b['bulanan']) dari {{ $b['tenor'] }}@endif</div>
        <dl class="rin-daftar">
            <div><dt>Tagihan cicilan</dt><dd>{{ $rp($b['jumlah']) }}</dd></div>
            <div><dt>Sudah dibayar</dt><dd class="rin-hijau">{{ $rp($b['dibayar']) }}</dd></div>
            <div class="total"><dt>Sisa tagihan</dt><dd>{{ $rp($b['sisa']) }}</dd></div>
            @if ($b['sisa_denda'] > 0)
                <div><dt>Denda belum dibayar</dt><dd class="rin-merah">{{ $rp($b['sisa_denda']) }}</dd></div>
            @endif
            <div><dt>Jatuh tempo</dt><dd>{{ $b['jatuh_tempo'] }}</dd></div>
            <div><dt>Status</dt><dd><span class="pill {{ $b['kelas'] }}">{{ $b['status'] }}</span></dd></div>
        </dl>
        <a class="rin-tautan" href="{{ route('admin.pinjaman.show', $b['pinjaman_id']) }}">Buka data pinjaman →</a>
        <a class="rin-tautan" href="{{ route('admin.pembayaran.index') }}">Catat pembayaran →</a>
    </div>
@endforeach

@foreach ($aktivitas as $i => $a)
    <div class="rincian" id="rin-akt-{{ $i }}" hidden tabindex="-1" role="dialog" aria-label="Rincian {{ $a['judul'] }}">
        <div class="rin-judul">{{ $a['judul'] }}</div>
        <div class="rin-subjudul">{{ $a['waktu_penuh'] }}</div>
        <dl class="rin-daftar">
            <div><dt>{{ $a['arah'] === 'masuk' ? 'Uang masuk' : 'Uang keluar' }}</dt><dd class="{{ $a['arah'] === 'masuk' ? 'rin-hijau' : 'rin-merah' }}">{{ $a['arah'] === 'masuk' ? '+' : '-' }}{{ $rp($a['jumlah']) }}</dd></div>
            <div><dt>{{ preg_match('/^\d+ anggota$/', $a['nama']) ? 'Jumlah' : 'Anggota' }}</dt><dd>{{ $a['nama'] }}</dd></div>
            @if ($a['via'])
                <div><dt>Melalui</dt><dd>{{ $a['via'] }}</dd></div>
            @endif
            @if ($a['kategori'] === 'bayar_pinjaman')
                <div><dt>Pokok</dt><dd>{{ $rp($a['pokok'] ?? 0) }}</dd></div>
                <div><dt>Jasa</dt><dd>{{ $rp($a['jasa'] ?? 0) }}</dd></div>
                @if (($a['denda'] ?? 0) > 0)
                    <div><dt>Denda</dt><dd>{{ $rp($a['denda']) }}</dd></div>
                @endif
            @endif
        </dl>
        @if ($a['ket'])
            <div class="rin-sub">Keterangan</div>
            <div>{{ $a['ket'] }}</div>
        @endif
        @if ($a['url'])
            <a class="rin-tautan" href="{{ $a['url'] }}">Buka rincian →</a>
        @endif
    </div>
@endforeach

@if ($grafikAdaData)
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js"></script>
    <script>
        (function () {
            var el = document.getElementById('grafikTren');
            if (!el) return;
            if (typeof Chart === 'undefined') {
                el.parentNode.innerHTML = '<div class="kosong-dash">Grafik tidak dapat dimuat. Periksa koneksi internet lalu muat ulang halaman.</div>';
                return;
            }
            var data = @json($grafik);
            var rupiah = function (n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n); };
            var ringkas = function (n) {
                if (n >= 1e9) return (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
                if (n >= 1e6) return (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
                if (n >= 1e3) return (n / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' rb';
                return n;
            };
            new Chart(el, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        { label: 'Simpanan masuk', data: data.simpanan, backgroundColor: '#3ea56b', borderRadius: 6, maxBarThickness: 30 },
                        { label: 'Cicilan diterima', data: data.cicilan, backgroundColor: '#6d3f80', borderRadius: 6, maxBarThickness: 30 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                        tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + rupiah(c.parsed.y); } } }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { callback: ringkas }, grid: { color: '#eeeef4' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        })();
    </script>
@endif

<script>
    // Jendela rincian: muncul tepat di bawah kartu/baris yang diklik, tertutup saat klik di luar atau tekan Esc.
    // Kursor sengaja dibiarkan biasa (bukan tangan) sesuai permintaan.
    (function () {
        var terbuka = null; // { pemicu, kotak }

        document.querySelectorAll('.rincian').forEach(function (k) { document.body.appendChild(k); });

        function posisi(pemicu, kotak) {
            var r = pemicu.getBoundingClientRect();
            var layar = document.documentElement.clientWidth;
            var kartu = pemicu.classList.contains('kpi');
            var lebar = Math.min(kartu ? Math.max(r.width, 330) : 340, layar - 16);
            var kiri = r.left + window.pageXOffset + (kartu ? 0 : 16);
            var batas = window.pageXOffset + layar - lebar - 8;
            kiri = Math.max(window.pageXOffset + 8, Math.min(kiri, batas));

            kotak.style.width = lebar + 'px';
            kotak.style.left = kiri + 'px';
            kotak.style.top = (r.bottom + window.pageYOffset + 8) + 'px';
        }

        function tutup(kembaliFokus) {
            if (!terbuka) return;
            terbuka.kotak.hidden = true;
            terbuka.pemicu.classList.remove('terbuka');
            terbuka.pemicu.setAttribute('aria-expanded', 'false');
            if (kembaliFokus) terbuka.pemicu.focus();
            terbuka = null;
        }

        function buka(pemicu, lewatKeyboard) {
            var kotak = document.getElementById(pemicu.getAttribute('data-rincian'));
            if (!kotak) return;
            tutup(false);
            kotak.hidden = false;
            posisi(pemicu, kotak);
            pemicu.classList.add('terbuka');
            pemicu.setAttribute('aria-expanded', 'true');
            terbuka = { pemicu: pemicu, kotak: kotak };
            if (lewatKeyboard) kotak.focus();
        }

        document.addEventListener('click', function (e) {
            var pemicu = e.target.closest('[data-rincian]');
            var diTautan = e.target.closest('a, button, form, input, select, textarea');

            if (pemicu) {
                if (diTautan) return; // tautan atau tombol di dalam baris tetap berfungsi seperti biasa
                if (terbuka && terbuka.pemicu === pemicu) tutup(false); else buka(pemicu, false);
                return;
            }
            if (terbuka && !e.target.closest('.rincian')) tutup(false);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && terbuka) { tutup(true); return; }
            if (e.key === 'Enter' || e.key === ' ') {
                var p = e.target;
                if (p && p.hasAttribute && p.hasAttribute('data-rincian')) {
                    e.preventDefault();
                    if (terbuka && terbuka.pemicu === p) tutup(false); else buka(p, true);
                }
            }
        });

        window.addEventListener('resize', function () { if (terbuka) posisi(terbuka.pemicu, terbuka.kotak); });
        document.addEventListener('scroll', function (e) { if (terbuka && e.target !== document) tutup(false); }, true);
    })();
</script>

@if ($super)
    @include('persetujuan._tolak-js')
@endif
@endsection