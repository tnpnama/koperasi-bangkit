@extends('layouts.app')

@section('title', 'Neraca Keuangan')
@section('subtitle', 'Ringkasan keuangan koperasi')

@section('content')
@include('neraca._tab', ['aktif' => 'neraca'])
@php
    $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
    $namaBulan = config('koperasi.nama_bulan');
    $label = config('koperasi.jenis_singkat');
    $seimbang = $totalAktiva === $totalPasiva;
    $sebelum = $bulanLalu;
    $sesudah = ($bulan === now()->month && $tahun === now()->year) ? null : \Carbon\Carbon::create($tahun, $bulan, 1)->addMonth();

    // Perubahan dibanding bulan lalu: panah dan warna
    $delta = function ($sekarang, $kunci) use ($banding, $rp) {
        if (! $banding) return '<span class="text-muted">-</span>';
        $d = $sekarang - $banding[$kunci];
        if ($d === 0) return '<span class="text-muted">tetap</span>';
        return '<span class="' . ($d > 0 ? 'text-success' : 'text-danger') . '"><i class="bi bi-arrow-' . ($d > 0 ? 'up' : 'down') . '-short"></i>' . $rp(abs($d)) . '</span>';
    };
    $bukaCocok = session('buka_modal') === 'modalCocok';
@endphp
@include('simpanan._gaya')
<style>
    .tabel-neraca td:nth-child(n+2), .tabel-neraca th:nth-child(n+2) { text-align: right; white-space: nowrap; }
    .tabel-neraca .sub td { font-size: 13px; color: #666; }
    .tabel-neraca .sub td:first-child { padding-left: 28px; }
    .tabel-neraca .total td { font-weight: 700; background: #f4f4f8; }
    .panel-dash.auto { height: auto; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('peringatan')) <div class="alert alert-warning py-2">{{ session('peringatan') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-3">
    @if ($sebelum)
        <a href="{{ route('admin.neraca.index', ['bulan' => $sebelum[0], 'tahun' => $sebelum[1]]) }}" class="btn btn-outline-dark" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
    @endif
    <select name="bulan" class="form-select w-auto" aria-label="Bulan" onchange="this.form.submit()">
        @foreach ($namaBulan as $n => $nm) <option value="{{ $n }}" @selected($n === $bulan)>{{ $nm }}</option> @endforeach
    </select>
    <select name="tahun" class="form-select w-auto" aria-label="Tahun" onchange="this.form.submit()">
        @foreach ($daftarTahun as $th) <option value="{{ $th }}" @selected($th === $tahun)>{{ $th }}</option> @endforeach
    </select>
    @if ($sesudah)
        <a href="{{ route('admin.neraca.index', ['bulan' => $sesudah->month, 'tahun' => $sesudah->year]) }}" class="btn btn-outline-dark" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
    @endif
    <span class="badge text-bg-light border fs-6 fw-normal">Posisi per {{ \Carbon\Carbon::parse($sampai)->format('d/m/Y') }}</span>
    <div class="ms-auto d-flex gap-2">
        <a href="{{ route('admin.laporan.neraca', ['bulan' => $bulan, 'tahun' => $tahun]) }}" target="_blank" class="btn btn-outline-dark"><i class="bi bi-printer"></i> Cetak</a>
        <button type="button" class="tb tb-ungu" data-bs-toggle="modal" data-bs-target="#modalCocok"><i class="bi bi-check2-square"></i> Cocokkan Kas</button>
    </div>
</form>

{{-- ===== 4 kartu ===== --}}
<div class="row g-2 mb-3">
    @foreach ([
        ['Total Harta (Aktiva)', $totalAktiva, 'bi-bank', 'var(--nila)', 'totalAktiva', 'Kas + piutang pinjaman'],
        ['Kas Tersedia', $kas, 'bi-wallet2', 'var(--oranye)', 'kas', 'Uang yang ada di koperasi'],
        ['Piutang Pinjaman', $piutang, 'bi-cash-stack', 'var(--ungu)', 'piutang', 'Pokok yang belum kembali'],
        ['Simpanan Anggota', $simpanan, 'bi-coin', 'var(--hijau)', 'simpanan', 'Milik anggota, semua jenis'],
    ] as [$jdl, $nilai, $ikon, $warna, $kunci, $ket])
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kartu-stat" style="--c: {{ $warna }}">
                <i class="bi {{ $ikon }} ikon"></i>
                <div class="label">{{ $jdl }}</div>
                <div class="angka" style="font-size:1.7rem">{{ $rp($nilai) }}</div>
                <div class="ket text-muted">{{ $ket }}</div>
                <div class="small mt-1">{!! $delta($nilai, $kunci) !!} <span class="text-muted">dari bulan lalu</span></div>
            </div>
        </div>
    @endforeach
</div>

{{-- ===== Status Cocokkan Kas ===== --}}
@if ($cocokTerakhir)
    @php $cocok = (int) $cocokTerakhir->selisih === 0; @endphp
    <div class="alert {{ $cocok ? 'alert-success' : 'alert-warning' }} py-2 d-flex flex-wrap justify-content-between gap-2">
        <div>
            <i class="bi {{ $cocok ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' }}"></i>
            Terakhir dicocokkan <strong>{{ $cocokTerakhir->tanggal->format('d/m/Y') }}</strong> oleh {{ $cocokTerakhir->dicatat_oleh_nama }}:
            @if ($cocok) kas sistem sama dengan uang yang ada.
            @else selisih <strong>{{ $rp($cocokTerakhir->selisih) }}</strong> ({{ $cocokTerakhir->selisih > 0 ? 'uang lebih banyak dari catatan' : 'uang lebih sedikit dari catatan' }}).
            @endif
        </div>
    </div>
@else
    <div class="alert alert-secondary py-2"><i class="bi bi-info-circle"></i> Kas belum pernah dicocokkan dengan uang yang sebenarnya. Tekan <strong>Cocokkan Kas</strong> untuk memeriksanya.</div>
@endif

@if ($kas < 0)
    <div class="alert alert-warning py-2">
        Kas bernilai minus. Periksa <strong>modal awal</strong> di <strong>Konfigurasi Sistem</strong>, atau catat pemasukan lain yang belum tercatat.
    </div>
@endif

{{-- ===== Aktiva dan Pasiva ===== --}}
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="panel-dash auto">
            <div class="judul"><span>Harta Koperasi (Aktiva)</span><span class="small text-muted fw-normal">uang dan hak tagih yang dimiliki</span></div>
            <table class="table tabel-dash tabel-neraca mb-0">
                <thead><tr><th>Keterangan</th><th>Jumlah</th><th>Dari bulan lalu</th></tr></thead>
                <tbody>
                    <tr><td>Kas</td><td>{{ $rp($kas) }}</td><td>{!! $delta($kas, 'kas') !!}</td></tr>
                    <tr><td>Piutang Pinjaman (pokok)</td><td>{{ $rp($piutang) }}</td><td>{!! $delta($piutang, 'piutang') !!}</td></tr>
                    <tr class="total"><td>Total Aktiva</td><td>{{ $rp($totalAktiva) }}</td><td>{!! $delta($totalAktiva, 'totalAktiva') !!}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-dash auto">
            <div class="judul"><span>Sumber Dana (Pasiva)</span><span class="small text-muted fw-normal">harta itu milik siapa</span></div>
            <table class="table tabel-dash tabel-neraca mb-0">
                <thead><tr><th>Keterangan</th><th>Jumlah</th><th>Dari bulan lalu</th></tr></thead>
                <tbody>
                    <tr><td>Simpanan Anggota</td><td>{{ $rp($simpanan) }}</td><td>{!! $delta($simpanan, 'simpanan') !!}</td></tr>
                    @foreach (\App\Support\Simpanan::JENIS as $j)
                        <tr class="sub"><td>{{ $label[$j] }}</td><td>{{ $rp($perJenis[$j]) }}</td><td></td></tr>
                    @endforeach
                    <tr><td>Modal Awal</td><td>{{ $rp($modal) }}</td><td></td></tr>
                    <tr><td>SHU Berjalan (belum dibagi)</td><td>{{ $rp($shuBerjalan) }}</td><td>{!! $delta($shuBerjalan, 'shuBerjalan') !!}</td></tr>
                    <tr class="sub"><td>Jasa dan denda diterima</td><td>{{ $rp($jasaDiterima) }}</td><td></td></tr>
                    <tr class="sub"><td>Pemasukan lain</td><td>{{ $rp($pemasukanLain) }}</td><td></td></tr>
                    <tr class="sub"><td>Biaya operasional (mengurangi)</td><td>-{{ $rp($biaya) }}</td><td></td></tr>
                    <tr class="sub"><td>SHU yang sudah dibagikan (mengurangi)</td><td>-{{ $rp($shuDibagikan) }}</td><td></td></tr>
                    <tr class="total"><td>Total Pasiva</td><td>{{ $rp($totalPasiva) }}</td><td>{!! $delta($totalPasiva, 'totalPasiva') !!}</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="alert {{ $seimbang ? 'alert-success' : 'alert-danger' }} py-2">
    @if ($seimbang)
        <i class="bi bi-check-circle-fill"></i> Hitungan konsisten: Total Aktiva sama dengan Total Pasiva.
        <span class="text-muted">Ini hanya memeriksa rumusnya. Untuk memastikan catatan sesuai uang sebenarnya, gunakan <strong>Cocokkan Kas</strong>.</span>
    @else
        <i class="bi bi-exclamation-triangle-fill"></i> Hitungan belum konsisten (selisih {{ $rp($totalAktiva - $totalPasiva) }}). Mohon laporkan ke pembuat sistem.
    @endif
</div>

{{-- ===== Riwayat pengecekan kas ===== --}}
<div class="panel-dash auto mb-3">
    <div class="judul"><span>Riwayat Cocokkan Kas</span></div>
    <div class="table-responsive">
        <table class="table tabel-dash table-hover mb-0">
            <thead><tr><th>Tanggal</th><th class="text-end">Kas sistem</th><th class="text-end">Tunai</th><th class="text-end">Rekening</th><th class="text-end">Selisih</th><th>Keterangan</th><th>Dicatat oleh</th></tr></thead>
            <tbody>
                @forelse ($riwayatCocok as $c)
                    <tr>
                        <td class="text-nowrap">{{ $c->tanggal->format('d/m/Y') }}</td>
                        <td class="text-end">{{ $rp($c->kas_sistem) }}</td>
                        <td class="text-end">{{ $rp($c->tunai) }}</td>
                        <td class="text-end">{{ $rp($c->bank) }}</td>
                        <td class="text-end fw-semibold"><span class="pill {{ (int) $c->selisih === 0 ? 'pill-lunas' : 'pill-belum' }}">{{ (int) $c->selisih === 0 ? 'Cocok' : $rp($c->selisih) }}</span></td>
                        <td class="small">{{ $c->keterangan ?: '-' }}</td>
                        <td class="small">{{ $c->dicatat_oleh_nama }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">Belum ada pengecekan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<details class="mb-3">
    <summary class="small fw-semibold" style="cursor:pointer">Apa itu Aktiva dan Pasiva? Bagaimana angka ini dihitung?</summary>
    <div class="small text-muted mt-2">
        <p class="mb-1"><strong>Aktiva</strong> = harta koperasi: uang yang dipegang (Kas) dan uang yang masih dipinjam anggota (Piutang).
            <strong>Pasiva</strong> = asal harta itu: milik anggota (Simpanan), modal awal, dan hasil usaha yang belum dibagi (SHU Berjalan). Jumlah keduanya harus sama.</p>
        <p class="mb-0">Kas = simpanan + modal awal + pembayaran pinjaman + pemasukan lain − pinjaman dicairkan − biaya − SHU yang dibagikan.
            Piutang = pinjaman dicairkan − bagian pokok yang sudah dibayar (pokok dan jasa dalam cicilan diperkirakan menurut perbandingan pokok dan total tagihan).</p>
    </div>
</details>

{{-- ===== Jendela Cocokkan Kas ===== --}}
<div class="modal fade" id="modalCocok" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.neraca.cocok-kas.simpan') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Cocokkan Kas</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                @if ($bukaCocok && $errors->any())
                    <div class="alert alert-danger py-2">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div>
                @endif
                <p class="small text-muted">Hitung uang yang benar-benar ada pada tanggal ini, lalu isi di bawah. Sistem menunjukkan selisihnya dengan catatan.</p>
                <div class="mb-2">
                    <label class="form-label fw-semibold" for="cTanggal">Tanggal pengecekan</label>
                    <input type="date" id="cTanggal" name="tanggal" class="form-control" value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Kas menurut sistem</span><strong id="cKas">...</strong></div>
                <div class="row g-2 mt-1">
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="cTunai">Uang tunai</label>
                        <div class="input-group"><span class="input-group-text">Rp</span><input type="text" id="cTunai" name="tunai" class="form-control cNominal" inputmode="numeric" autocomplete="off" value="{{ old('tunai') }}" required></div>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="cBank">Saldo rekening</label>
                        <div class="input-group"><span class="input-group-text">Rp</span><input type="text" id="cBank" name="bank" class="form-control cNominal" inputmode="numeric" autocomplete="off" value="{{ old('bank') }}" required></div>
                    </div>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted">Total uang yang ada</span><strong id="cTotal">Rp 0</strong></div>
                <div class="d-flex justify-content-between py-2"><span class="text-muted">Selisih</span><strong id="cSelisih">-</strong></div>
                <div class="mb-0">
                    <label class="form-label fw-semibold" for="cKet">Keterangan <span class="text-muted fw-normal">(wajib kalau ada selisih)</span></label>
                    <input type="text" id="cKet" name="keterangan" maxlength="255" class="form-control" value="{{ old('keterangan') }}" placeholder="Contoh: setoran Pak A belum dicatat">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="tb tb-ungu">Simpan Hasil</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var rp = function (n) { return (n < 0 ? '-' : '') + 'Rp ' + Math.abs(n).toLocaleString('id-ID'); };
        var kas = null;
        var tgl = document.getElementById('cTanggal'), tunai = document.getElementById('cTunai'), bank = document.getElementById('cBank');
        var angka = function (el) { return parseInt(el.value.replace(/\D/g, ''), 10) || 0; };

        function hitung() {
            var total = angka(tunai) + angka(bank);
            document.getElementById('cTotal').textContent = rp(total);
            var s = document.getElementById('cSelisih');
            if (kas === null) { s.textContent = '-'; s.className = ''; return; }
            var d = total - kas;
            s.textContent = d === 0 ? 'Cocok' : rp(d) + (d > 0 ? ' (uang lebih banyak)' : ' (uang lebih sedikit)');
            s.className = d === 0 ? 'text-success' : 'text-danger';
        }
        function muatKas() {
            kas = null; document.getElementById('cKas').textContent = '...'; hitung();
            fetch(@json(route('admin.neraca.cocok-kas.kas')) + '?tanggal=' + encodeURIComponent(tgl.value), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
                .then(function (j) { kas = j.kas; document.getElementById('cKas').textContent = rp(kas); hitung(); })
                .catch(function () { document.getElementById('cKas').textContent = 'gagal dimuat'; });
        }
        document.querySelectorAll('.cNominal').forEach(function (el) {
            el.addEventListener('input', function () {
                var a = el.value.replace(/\D/g, '');
                el.value = a ? Number(a).toLocaleString('id-ID') : '';
                hitung();
            });
        });
        tgl.addEventListener('change', muatKas);
        document.getElementById('modalCocok').addEventListener('show.bs.modal', muatKas);
        @if ($bukaCocok) window.addEventListener('load', function () { bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCocok')).show(); }); @endif
        hitung();
    })();
</script>
@endsection
