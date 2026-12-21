@extends('layouts.app')

@section('title', 'Detail Simpanan')
@section('subtitle', $anggota->nama_lengkap)

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $kartu = [
        ['Simpanan Pokok', 'pokok', 'var(--nila)', 'bi-bank'],
        ['Simpanan Wajib', 'wajib', 'var(--hijau)', 'bi-calendar-check'],
        ['SHR', 'shr', 'var(--oranye)', 'bi-gift'],
        ['Simpanan Lainnya', 'sukarela', 'var(--biru)', 'bi-piggy-bank'],
        ['Total Simpanan', 'total', 'var(--ungu)', 'bi-wallet2'],
    ];
    $pillTipe = ['Setoran' => 'pill-lunas', 'Penarikan' => 'pill-telat', 'Belum dibayar' => 'pill-belum'];
    $daftarJenis = array_values(array_unique(array_column($riwayat->all(), 'jenis')));
@endphp
@include('simpanan._gaya')

<div class="area-penuh">

    <div class="d-flex flex-wrap align-items-center gap-3">
        <a href="{{ route('admin.simpanan-data.index') }}" class="text-decoration-none">← Kembali ke Data Simpanan</a>
        <a href="{{ route('admin.anggota.show', $anggota) }}" class="text-decoration-none">Lihat data akun</a>
        <div class="ms-auto d-flex gap-2">
            @if ($anggota->status === 'aktif')
                <a href="{{ route('admin.setoran.index', ['anggota' => $anggota->id]) }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-box-arrow-in-down"></i> Setor</a>
            @endif
            <a href="{{ route('admin.penarikan.index', ['anggota' => $anggota->id]) }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-cash-coin"></i> Tarik</a>
        </div>
    </div>

    @if ($anggota->status !== 'aktif')
        <div class="alert alert-warning py-2 mb-0">Akun ini <strong>nonaktif</strong>.
            @if ($saldo['total'] > 0) Saldo simpanan masih ada dan perlu ditarik. @endif
        </div>
    @endif

    <div class="row g-2">
        @foreach ($kartu as [$nama, $kunci, $warna, $ikon])
            <div class="col-6 col-lg">
                <div class="kartu-stat" style="--c: {{ $warna }}">
                    <i class="bi {{ $ikon }} ikon"></i>
                    <div class="label">{{ $nama }}</div>
                    <div class="angka">{{ $rp($saldo[$kunci]) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="panel-dash panel-tabel">
        <div class="judul">
            <span>Riwayat Simpanan</span>
            <span class="small text-muted fw-normal" id="hitung">{{ $riwayat->count() }} data</span>
        </div>
        <div class="px-3 pb-2 d-flex flex-wrap align-items-center gap-2">
            <select id="fJenis" class="form-select form-select-sm w-auto" aria-label="Jenis">
                <option value="">Semua Jenis</option>
                @foreach ($daftarJenis as $j) <option>{{ $j }}</option> @endforeach
            </select>
            <select id="fTipe" class="form-select form-select-sm w-auto" aria-label="Tipe">
                <option value="">Semua Tipe</option><option>Setoran</option><option>Penarikan</option><option>Belum dibayar</option>
            </select>
            <label class="small text-muted ms-2 mb-0" for="fDari">Dari</label>
            <input type="date" id="fDari" class="form-control form-control-sm w-auto">
            <label class="small text-muted mb-0" for="fSampai">sampai</label>
            <input type="date" id="fSampai" class="form-control form-control-sm w-auto">
            <button type="button" id="fReset" class="btn btn-sm btn-outline-secondary">Reset</button>
        </div>
        <div class="gulung-tabel">
            <table class="table tabel-dash mb-0">
                <thead>
                    <tr><th>Tanggal</th><th>Jenis</th><th>Tipe</th><th class="text-end">Nominal</th><th>Keterangan</th><th>Dicatat Oleh</th></tr>
                </thead>
                <tbody id="isi">
                    @forelse ($riwayat as $r)
                        <tr data-jenis="{{ $r['jenis'] }}" data-tipe="{{ $r['tipe'] }}" data-tgl="{{ $r['tgl'] }}">
                            <td class="text-nowrap">{{ $r['tanggal'] }}</td>
                            <td>{{ $r['jenis'] }}</td>
                            <td><span class="pill {{ $pillTipe[$r['tipe']] }}">{{ $r['tipe'] }}</span></td>
                            <td class="text-end text-nowrap fw-semibold {{ $r['tanda'] === '-' ? 'text-danger' : ($r['tanda'] === '+' ? 'text-success' : 'text-muted') }}">
                                {{ $r['tanda'] }}{{ $rp($r['nominal']) }}
                            </td>
                            <td>
                                {{ $r['ket'] ?: '-' }}
                                @if ($r['atas_nama'] !== $anggota->nama_lengkap)
                                    <div class="small text-muted">a.n. {{ $r['atas_nama'] }}</div>
                                @endif
                            </td>
                            <td>{{ $r['oleh'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat simpanan.</td></tr>
                    @endforelse
                    <tr id="kosong" style="display:none"><td colspan="6" class="text-center text-muted py-4">Tidak ada yang cocok dengan penyaring.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    var f = ['fJenis', 'fTipe', 'fDari', 'fSampai'].map(function (id) { return document.getElementById(id); });
    function saring() {
        var baris = document.querySelectorAll('#isi tr[data-tgl]');
        var n = 0;
        baris.forEach(function (tr) {
            var ok = (!f[0].value || tr.dataset.jenis === f[0].value)
                  && (!f[1].value || tr.dataset.tipe === f[1].value)
                  && (!f[2].value || tr.dataset.tgl >= f[2].value)
                  && (!f[3].value || tr.dataset.tgl <= f[3].value);
            tr.style.display = ok ? '' : 'none';
            if (ok) { n++; }
        });
        document.getElementById('hitung').textContent = n + ' data';
        document.getElementById('kosong').style.display = (baris.length && n === 0) ? '' : 'none';
    }
    f.forEach(function (el) { el.addEventListener('change', saring); });
    document.getElementById('fReset').addEventListener('click', function () {
        f.forEach(function (el) { el.value = ''; });
        saring();
    });
})();
</script>
@endsection