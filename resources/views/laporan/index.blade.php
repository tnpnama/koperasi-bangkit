@extends('layouts.app')

@section('title', 'Ekspor Laporan')
@section('subtitle', 'Cetak atau unduh laporan koperasi')

@section('content')
@include('simpanan._gaya')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $namaBulan = config('koperasi.nama_bulan');
    $namaJenis = [
        'neraca' => 'Neraca', 'buku-kas' => 'Buku Kas', 'simpanan' => 'Simpanan Anggota', 'piutang' => 'Piutang Pinjaman',
        'shu' => 'SHU', 'surat-perjanjian' => 'Surat Perjanjian', 'surat-piutang' => 'Surat Piutang',
    ];

    // [judul, keterangan, rute, perlu bulan?, perlu tahun?, perlu periode SHU?]
    $kelompok = [
        'Keuangan' => [
            ['Neraca', 'Aktiva dan pasiva koperasi pada akhir bulan yang dipilih.', 'admin.laporan.neraca', true, true, false],
            ['Buku Kas', 'Uang masuk dan keluar dalam satu bulan, lengkap dengan saldo.', 'admin.laporan.buku-kas', true, true, false],
            ['Piutang Pinjaman', 'Pinjaman yang masih aktif beserta sisa tagihan dan denda.', 'admin.laporan.piutang', false, false, false],
        ],
        'Anggota' => [
            ['Simpanan Anggota', 'Saldo Pokok, Wajib, SHR, dan Simpanan Lainnya semua anggota.', 'admin.laporan.simpanan', false, false, false],
        ],
        'RAT' => [
            ['SHU', 'Pembagian SHU per anggota untuk satu periode RAT.', 'admin.laporan.shu', false, false, true],
        ],
    ];
@endphp
<style>
    .kartu-lap { background: #fff; border: 1px solid var(--garis); border-radius: 14px; padding: 16px; height: 100%; display: flex; flex-direction: column; }
    .kartu-lap h3 { font-size: 16px; font-weight: 700; margin: 0 0 4px; }
    .kartu-lap p { font-size: 13px; color: #666; flex-grow: 1; }
    .judul-kelompok { font-size: 13px; text-transform: uppercase; letter-spacing: .04em; color: #6d3f80; font-weight: 700; margin: 6px 0 8px; }
</style>

<ul class="nav nav-tabs tab-simpanan mb-3" id="tab-ekspor" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#p-laporan" type="button">Laporan</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#p-surat" type="button">Surat Pinjaman</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#p-riwayat" type="button">Riwayat Cetak</button></li>
</ul>

<div class="tab-content">
    {{-- ===== Laporan ===== --}}
    <div class="tab-pane fade show active" id="p-laporan">
        <div class="alert alert-info py-2">
            <i class="bi bi-info-circle"></i>
            <strong>Pratinjau</strong> membuka laporan yang bisa disunting dulu (judul, paragraf, catatan kaki, nama penanda tangan), lalu dicetak atau disimpan sebagai PDF.
            Angka dan tabel tidak bisa diubah. <strong>Excel</strong> mengunduh berkas .xlsx. Laporan berisi data anggota dan hanya untuk pengurus.
        </div>

        @foreach ($kelompok as $nama => $daftar)
            <div class="judul-kelompok">{{ $nama }}</div>
            <div class="row g-3 mb-3">
                @foreach ($daftar as [$judul, $ket, $rute, $perluBulan, $perluTahun, $perluPeriode])
                    <div class="col-md-6 col-xl-4">
                        <form method="GET" action="{{ route($rute) }}" class="kartu-lap">
                            <h3>{{ $judul }}</h3>
                            <p>{{ $ket }}</p>

                            @if ($perluBulan || $perluTahun)
                                <div class="d-flex gap-2 mb-3">
                                    @if ($perluBulan)
                                        <select name="bulan" class="form-select form-select-sm" aria-label="Bulan">
                                            @foreach ($namaBulan as $n => $nm)
                                                <option value="{{ $n }}" @selected($n === $bulan)>{{ $nm }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    <select name="tahun" class="form-select form-select-sm" aria-label="Tahun">
                                        @foreach ($daftarTahun as $t)
                                            <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            @if ($perluPeriode)
                                <select name="periode" class="form-select form-select-sm mb-3" aria-label="Periode SHU">
                                    <option value="">Periode berjalan (sementara)</option>
                                    @foreach ($periodeShu as $ps)
                                        <option value="{{ $ps->id }}">{{ $ps->nama }} (resmi)</option>
                                    @endforeach
                                </select>
                            @endif

                            <div class="d-flex gap-2">
                                <button type="submit" class="tb tb-ungu"><i class="bi bi-eye"></i> Pratinjau</button>
                                <button type="submit" name="format" value="xlsx" class="btn btn-outline-success"><i class="bi bi-file-earmark-spreadsheet"></i> Excel</button>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    {{-- ===== Surat Pinjaman ===== --}}
    <div class="tab-pane fade" id="p-surat">
        <div class="panel-dash mb-3" style="height:auto">
            <div class="judul">
                <span>Surat Pinjaman <span class="text-muted small" id="jumlah-surat"></span></span>
                <div class="d-flex gap-2">
                    <select id="saring-status" class="form-select form-select-sm" style="width:auto" aria-label="Status">
                        <option value="">Semua status</option>
                        <option value="aktif">Aktif</option>
                        <option value="lunas">Lunas</option>
                    </select>
                    <input type="search" id="cari-surat" class="form-control form-control-sm" style="width:240px" placeholder="Cari nama peminjam..." autocomplete="off">
                </div>
            </div>
            <div class="px-3 pb-2 small text-muted">
                <strong>Perjanjian</strong>: ketentuan dan jadwal cicilan, untuk ditandatangani. <strong>Piutang</strong>: sisa kewajiban per hari ini.
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size:14px">
                    <thead class="table-light">
                        <tr><th>Peminjam</th><th>Jenis</th><th class="text-end">Pokok</th><th>Tgl Cair</th><th>Status</th><th>Surat</th></tr>
                    </thead>
                    <tbody id="isi-surat">
                        @foreach ($pinjaman as $p)
                            <tr data-nama="{{ mb_strtolower($p->nama_anggota) }}" data-status="{{ $p->status === 'lunas' ? 'lunas' : 'aktif' }}">
                                <td>{{ $p->nama_anggota }}</td>
                                <td>{{ $p->labelJenis() }}</td>
                                <td class="text-end">{{ $rp($p->nominal) }}</td>
                                <td>{{ $p->tanggal_cair->format('d/m/Y') }}</td>
                                <td><span class="pill {{ $p->status === 'lunas' ? 'pill-lunas' : 'pill-biru' }}">{{ $p->status === 'lunas' ? 'Lunas' : 'Aktif' }}</span></td>
                                <td class="text-nowrap">
                                    <a href="{{ route('admin.laporan.surat', [$p, 'perjanjian']) }}" class="btn btn-sm btn-outline-dark" target="_blank">Perjanjian</a>
                                    <a href="{{ route('admin.laporan.surat', [$p, 'piutang']) }}" class="btn btn-sm btn-outline-dark" target="_blank">Piutang</a>
                                </td>
                            </tr>
                        @endforeach
                        <tr id="kosong-surat" style="display:none"><td colspan="6" class="text-center text-muted py-4">Tidak ada pinjaman yang cocok.</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="text-center py-2"><button type="button" class="btn btn-sm btn-outline-secondary" id="muat-lagi" style="display:none">Tampilkan lebih banyak</button></div>
        </div>
    </div>

    {{-- ===== Riwayat Cetak ===== --}}
    <div class="tab-pane fade" id="p-riwayat">
        <div class="panel-dash mb-3" style="height:auto">
            <div class="judul"><span>Riwayat Cetak (100 terakhir)</span></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size:14px">
                    <thead class="table-light">
                        <tr><th>Waktu</th><th>Dokumen</th><th>Periode / Nomor</th><th>Format</th><th>Oleh</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayat as $r)
                            <tr>
                                <td>{{ $r->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $r->judul }} <span class="text-muted small">({{ $namaJenis[$r->jenis] ?? $r->jenis }})</span></td>
                                <td>{{ $r->periode ?: '-' }}</td>
                                <td><span class="pill {{ $r->format === 'xlsx' ? 'pill-lunas' : 'pill-biru' }}">{{ $r->format === 'xlsx' ? 'Excel' : 'Cetak / PDF' }}</span></td>
                                <td>{{ $r->dicetak_oleh_nama }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada laporan yang dicetak.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="form-text px-3 pb-3">Tercatat saat tombol Cetak ditekan atau Excel diunduh. Sistem tidak bisa memastikan cetakan benar-benar selesai.</div>
        </div>
    </div>
</div>

<script>
(function () {
    var baris = Array.prototype.slice.call(document.querySelectorAll('#isi-surat tr[data-nama]'));
    var kosong = document.getElementById('kosong-surat');
    var tombol = document.getElementById('muat-lagi');
    var cari = document.getElementById('cari-surat');
    var status = document.getElementById('saring-status');
    var info = document.getElementById('jumlah-surat');
    var batas = 25;

    function terapkan() {
        var q = cari.value.trim().toLowerCase(), st = status.value, cocok = 0, tampil = 0;
        baris.forEach(function (tr) {
            var ok = (q === '' || tr.dataset.nama.indexOf(q) !== -1) && (st === '' || tr.dataset.status === st);
            if (ok) cocok++;
            var lihat = ok && tampil < batas;
            if (lihat) tampil++;
            tr.style.display = lihat ? '' : 'none';
        });
        kosong.style.display = cocok === 0 ? '' : 'none';
        tombol.style.display = cocok > tampil ? '' : 'none';
        info.textContent = '(' + cocok + ' pinjaman)';
    }
    cari.addEventListener('input', function () { batas = 25; terapkan(); });
    status.addEventListener('change', function () { batas = 25; terapkan(); });
    tombol.addEventListener('click', function () { batas += 25; terapkan(); });
    terapkan();

    // Ingat tab terakhir lewat alamat (#surat, #riwayat)
    var peta = { '#surat': '#p-surat', '#riwayat': '#p-riwayat' };
    if (peta[location.hash]) {
        var b = document.querySelector('[data-bs-target="' + peta[location.hash] + '"]');
        if (b && window.bootstrap) new bootstrap.Tab(b).show();
    }
})();
</script>
@endsection
