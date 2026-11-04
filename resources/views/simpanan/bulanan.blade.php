@extends('layouts.app')

@section('title', 'Input Simpanan Bulanan')
@section('subtitle', 'Catat simpanan wajib & SHR anggota per bulan')

@section('content')
@php $namaBulan = config('koperasi.nama_bulan'); @endphp
<style>
    .pill-abu { background: #e5e5ea; color: #666; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<form method="GET" class="d-flex flex-wrap align-items-end gap-2 mb-3">
    <div>
        <label class="form-label fw-bold small mb-1">Periode</label>
        <div class="d-flex gap-2">
            <select name="bulan" class="form-select">
                @foreach ($namaBulan as $n => $nm)
                    <option value="{{ $n }}" @selected($n === $bulan)>{{ $nm }}</option>
                @endforeach
            </select>
            <select name="tahun" class="form-select">
                @foreach ($daftarTahun as $th)
                    <option value="{{ $th }}" @selected($th === $tahun)>{{ $th }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-dark">Tampilkan</button>
        </div>
    </div>
    <div class="ms-auto">
        <span class="badge text-bg-light border fs-6 fw-normal">Periode: {{ $namaBulan[$bulan] }} {{ $tahun }}</span>
    </div>
</form>

@if ($masaDepan)
    <div class="alert alert-warning py-2">Periode ini belum berjalan, jadi belum bisa diinput.</div>
@endif

<div class="panel-dash p-3 mb-3" style="height:auto">
    <div class="fw-semibold mb-2">Progress Simpanan Bulan Ini — {{ $jumlah['lunas'] }} anggota sudah lunas</div>
    <div class="progress mb-1" style="height:12px">
        <div class="progress-bar" style="width: {{ $persen }}%; background: var(--hijau)"></div>
    </div>
    <small class="text-muted">
        {{ $persen }}% • {{ $jumlah['lunas'] }} Lunas • {{ $jumlah['belum'] }} Belum • {{ $jumlah['total'] }} Total
        @if ($jumlah['draft'] > 0) • {{ $jumlah['draft'] }} belum disimpan @endif
    </small>
</div>

<form method="POST" action="{{ route('admin.simpanan-bulanan.simpan') }}" id="formBulanan">
    @csrf
    <input type="hidden" name="bulan" value="{{ $bulan }}">
    <input type="hidden" name="tahun" value="{{ $tahun }}">

    <div class="panel-dash" style="height:auto">
        <div class="p-3 d-flex flex-wrap gap-2 align-items-center border-bottom">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="pilihSemua">
                <label class="form-check-label" for="pilihSemua">Pilih Semua</label>
            </div>
            <input type="text" id="cariNama" class="form-control" style="max-width:240px" placeholder="Cari nama anggota...">
            <button type="button" id="tandaiSemua" class="btn btn-outline-dark">
                <i class="bi bi-check2-all"></i> Tandai Semua Lunas
            </button>
            <div class="ms-auto d-flex flex-wrap align-items-center gap-3">
                <span class="small text-muted">
                    Dicentang: <strong id="hitungCentang">0</strong> dari {{ $jumlah['total'] }}
                    • Total potongan: <strong id="totalCentang">Rp 0</strong>
                </span>
                <button type="submit" class="tb tb-ungu" @disabled($masaDepan)>
                    <i class="bi bi-save"></i> Simpan Perubahan
                </button>
            </div>
        </div>

        <div class="px-3 py-2 small text-muted border-bottom" style="background:#fafafa">
            <i class="bi bi-info-circle"></i>
            Bawaan: semua anggota tercentang (lunas). Hapus centang pada anggota yang <strong>belum membayar</strong>, lalu klik Simpan Perubahan.
            @if ($periodeIni)
                Anggota yang punya pinjaman aktif: cicilan (pokok + jasa) dan denda yang sudah jatuh tempo ikut dipotong, dan otomatis tercatat sebagai pembayaran saat anggota dicentang lunas.
                Pembayaran cicilan yang sudah tersimpan tidak ikut dibatalkan bila centang dilepas nanti.
            @else
                Cicilan pinjaman hanya diproses di bulan berjalan. Untuk bulan lain, kolom cicilan tidak ditampilkan.
            @endif
        </div>

        <div class="table-responsive">
            <table class="table tabel-dash table-hover" id="tabelBulanan">
                <thead>
                    <tr>
                        <th style="width:40px"></th>
                        <th>No</th>
                        <th>Nama Anggota</th>
                        <th>Sim. Wajib</th>
                        <th>SHR</th>
                        @if ($periodeIni)
                            <th>Cicilan Pokok</th>
                            <th>Jasa</th>
                            <th>Denda</th>
                        @endif
                        <th>Total Potongan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftar as $i => $d)
                        <tr data-nama="{{ mb_strtolower($d->nama) }}">
                            <td>
                                <input class="form-check-input cek" type="checkbox" name="lunas[]" value="{{ $d->id }}"
                                       data-total="{{ $d->total }}" @checked($d->dicentang) @disabled($masaDepan)>
                            </td>
                            <td>{{ $i + 1 }}</td>
                            <td>
                                {{ $d->nama }}
                                @unless ($d->aktif) <span class="badge text-bg-secondary ms-1">nonaktif</span> @endunless
                            </td>
                            <td>Rp {{ number_format($d->wajib, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($d->shr, 0, ',', '.') }}</td>
                            @if ($periodeIni)
                                <td>{{ $d->pokok > 0 ? 'Rp ' . number_format($d->pokok, 0, ',', '.') : '-' }}</td>
                                <td>{{ $d->jasa > 0 ? 'Rp ' . number_format($d->jasa, 0, ',', '.') : '-' }}</td>
                                <td class="{{ $d->denda > 0 ? 'text-danger' : '' }}">{{ $d->denda > 0 ? 'Rp ' . number_format($d->denda, 0, ',', '.') : '-' }}</td>
                            @endif
                            <td>Rp {{ number_format($d->total, 0, ',', '.') }}</td>
                            <td>
                                @if ($d->status === 'lunas')
                                    <span class="pill pill-lunas">Lunas</span>
                                @elseif ($d->status === 'belum')
                                    <span class="pill pill-belum">Belum</span>
                                @else
                                    <span class="pill pill-abu">Belum disimpan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $periodeIni ? 10 : 7 }}" class="text-center text-muted py-4">Belum ada anggota aktif.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>

<script>
    var cek = document.querySelectorAll('.cek');
    var pilihSemua = document.getElementById('pilihSemua');

    function hitung() {
        var n = 0, rp = 0;
        cek.forEach(function (c) {
            if (c.checked) { n++; rp += parseInt(c.dataset.total, 10); }
        });
        document.getElementById('hitungCentang').textContent = n;
        document.getElementById('totalCentang').textContent = 'Rp ' + rp.toLocaleString('id-ID');
        pilihSemua.checked = cek.length > 0 && n === cek.length;
    }

    cek.forEach(function (c) { c.addEventListener('change', hitung); });

    pilihSemua.addEventListener('change', function () {
        cek.forEach(function (c) { if (!c.disabled) { c.checked = pilihSemua.checked; } });
        hitung();
    });

    document.getElementById('tandaiSemua').addEventListener('click', function () {
        cek.forEach(function (c) { if (!c.disabled) { c.checked = true; } });
        hitung();
    });

    document.getElementById('cariNama').addEventListener('input', function () {
        var kata = this.value.toLowerCase();
        document.querySelectorAll('#tabelBulanan tbody tr[data-nama]').forEach(function (tr) {
            tr.style.display = tr.dataset.nama.indexOf(kata) !== -1 ? '' : 'none';
        });
    });

    document.getElementById('formBulanan').addEventListener('submit', function (e) {
        var n = 0;
        cek.forEach(function (c) { if (c.checked) { n++; } });
        var pesan = 'Simpan simpanan {{ $namaBulan[$bulan] }} {{ $tahun }}?\n' +
                    n + ' anggota lunas, ' + (cek.length - n) + ' belum dibayar.';
        if (!confirm(pesan)) { e.preventDefault(); }
    });

    hitung();
</script>
@endsection
