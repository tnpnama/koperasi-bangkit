@extends('layouts.app')

@section('title', 'Biaya & Pemasukan Lain')
@section('subtitle', 'Uang masuk atau keluar di luar simpanan dan pinjaman anggota')

@section('content')
@include('neraca._tab', ['aktif' => 'dana-lain'])
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $namaBulan = config('koperasi.nama_bulan');
    $sebelum = \Carbon\Carbon::create($tahun, $bulan, 1)->subMonth();
    $sesudah = ($bulan === now()->month && $tahun === now()->year) ? null : \Carbon\Carbon::create($tahun, $bulan, 1)->addMonth();
    $bukaTambah = session('buka_modal') === 'modalTambah' || ($errors->any() && old('arah'));
    $bukaBatal = $errors->has('alasan');
@endphp
@include('simpanan._gaya')

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="area-penuh">
    <div class="row g-2">
        @foreach ([['Pemasukan Lain', $totalMasuk, 'bi-arrow-down-circle', 'var(--hijau)'], ['Biaya Operasional', $totalBiaya, 'bi-arrow-up-circle', 'var(--oranye)'], ['Selisih Bulan Ini', $totalMasuk - $totalBiaya, 'bi-calculator', 'var(--ungu)']] as [$jdl, $nilai, $ikon, $warna])
            <div class="col-md-4">
                <div class="kartu-stat" style="--c: {{ $warna }}">
                    <i class="bi {{ $ikon }} ikon"></i>
                    <div class="label">{{ $jdl }}</div>
                    <div class="angka">{{ ($nilai < 0 ? '-' : '') . $rp(abs($nilai)) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <form method="GET" class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('admin.neraca.dana-lain', ['bulan' => $sebelum->month, 'tahun' => $sebelum->year]) }}" class="btn btn-outline-dark" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
        <select name="bulan" class="form-select w-auto" aria-label="Bulan" onchange="this.form.submit()">
            @foreach ($namaBulan as $n => $nm) <option value="{{ $n }}" @selected($n === $bulan)>{{ $nm }}</option> @endforeach
        </select>
        <select name="tahun" class="form-select w-auto" aria-label="Tahun" onchange="this.form.submit()">
            @foreach ($daftarTahun as $th) <option value="{{ $th }}" @selected($th === $tahun)>{{ $th }}</option> @endforeach
        </select>
        @if ($sesudah)
            <a href="{{ route('admin.neraca.dana-lain', ['bulan' => $sesudah->month, 'tahun' => $sesudah->year]) }}" class="btn btn-outline-dark" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
        @endif
        <input type="search" id="cari" class="form-control" style="width:260px; max-width:100%" placeholder="Cari keterangan atau kategori..." aria-label="Cari">
        <button type="button" class="tb tb-ungu ms-auto" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bi bi-plus-lg"></i> Catat Baru</button>
    </form>

    <div class="panel-dash panel-tabel">
        <ul class="nav nav-tabs tab-simpanan px-3 pt-2" id="tabDana">
            @foreach (['' => 'Semua', 'masuk' => 'Pemasukan', 'keluar' => 'Biaya', 'batal' => 'Dibatalkan'] as $k => $v)
                <li class="nav-item"><button type="button" class="nav-link {{ $k === '' ? 'active' : '' }}" data-filter="{{ $k }}">{{ $v }} <span class="badge text-bg-light"></span></button></li>
            @endforeach
        </ul>
        <div class="gulung-tabel">
            <table class="table tabel-dash table-hover mb-0">
                <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th class="text-end">Masuk</th><th class="text-end">Keluar</th><th>Dicatat oleh</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($daftar as $d)
                        <tr data-tab="{{ $d->batal() ? 'batal' : $d->arah }}" data-teks="{{ mb_strtolower($d->kategori_nama . ' ' . $d->keterangan) }}" @class(['text-muted' => $d->batal()])>
                            <td class="text-nowrap">{{ $d->tanggal->format('d/m/Y') }}</td>
                            <td><span class="pill {{ $d->batal() ? 'pill-abu' : ($d->arah === 'masuk' ? 'pill-lunas' : 'pill-belum') }}">{{ $d->kategori_nama }}</span></td>
                            <td>
                                <span @class(['text-decoration-line-through' => $d->batal()])>{{ $d->keterangan }}</span>
                                @if ($d->batal())
                                    <div class="small">Dibatalkan {{ $d->dibatalkan_pada->format('d/m/Y H:i') }} oleh {{ $d->dibatalkan_oleh_nama }}: {{ $d->alasan_batal }}</div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap fw-semibold {{ $d->batal() ? '' : 'text-success' }}">{{ $d->arah === 'masuk' ? $rp($d->jumlah) : '' }}</td>
                            <td class="text-end text-nowrap fw-semibold {{ $d->batal() ? '' : 'text-danger' }}">{{ $d->arah === 'keluar' ? $rp($d->jumlah) : '' }}</td>
                            <td class="small">{{ $d->dicatat_oleh_nama }}</td>
                            <td class="text-end">
                                @unless ($d->batal())
                                    <button type="button" class="btn btn-outline-danger btn-sm py-0" data-batal="{{ route('admin.neraca.dana-lain.batal', $d) }}" data-nama="{{ $d->kategori_nama }}, {{ $rp($d->jumlah) }}">Batalkan</button>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                    <tr class="kosong"><td colspan="7" class="text-center text-muted py-4">Belum ada catatan pada {{ $namaBulan[$bulan] }} {{ $tahun }}.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="small text-muted mt-2">Catatan yang salah tidak dihapus, tetapi dibatalkan dengan alasan, supaya jejaknya tetap ada. Catatan yang dibatalkan tidak ikut dihitung di Kas dan Neraca. Kategori diatur SuperAdmin di Konfigurasi Sistem.</div>

{{-- ===== Catat baru ===== --}}
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.neraca.dana-lain.simpan') }}" class="modal-content" id="formTambah">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Catat Biaya atau Pemasukan Lain</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                @if ($bukaTambah && $errors->any())
                    <div class="alert alert-danger py-2">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div>
                @endif
                <div class="mb-3">
                    <div class="btn-group w-100" role="group" aria-label="Jenis">
                        <input type="radio" class="btn-check" name="arah" id="arahKeluar" value="keluar" @checked(old('arah', 'keluar') === 'keluar')>
                        <label class="btn btn-outline-danger" for="arahKeluar">Biaya (uang keluar)</label>
                        <input type="radio" class="btn-check" name="arah" id="arahMasuk" value="masuk" @checked(old('arah') === 'masuk')>
                        <label class="btn btn-outline-success" for="arahMasuk">Pemasukan (uang masuk)</label>
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="dTanggal">Tanggal</label>
                        <input type="date" id="dTanggal" name="tanggal" class="form-control" value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold" for="dKategori">Kategori</label>
                        <select id="dKategori" name="kategori_id" class="form-select" required>
                            @foreach ($kategori as $k) <option value="{{ $k->id }}" data-arah="{{ $k->arah }}" @selected((int) old('kategori_id') === $k->id)>{{ $k->nama }}</option> @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="dJumlah">Jumlah</label>
                    <div class="input-group"><span class="input-group-text">Rp</span><input type="text" id="dJumlah" name="jumlah" class="form-control" inputmode="numeric" autocomplete="off" value="{{ old('jumlah') }}" required></div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold" for="dKet">Keterangan</label>
                    <input type="text" id="dKet" name="keterangan" maxlength="255" class="form-control" value="{{ old('keterangan') }}" placeholder="Contoh: fotokopi laporan RAT" required>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button><button type="submit" class="tb tb-ungu">Simpan</button></div>
        </form>
    </div>
</div>

{{-- ===== Batalkan ===== --}}
<div class="modal fade" id="modalBatal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content" id="formBatal">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Batalkan catatan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                @if ($bukaBatal) <div class="alert alert-danger py-2">{{ $errors->first('alasan') }}</div> @endif
                <p class="small">Catatan: <strong id="bNama"></strong>. Setelah dibatalkan, catatan tidak ikut dihitung di Kas dan Neraca, dan tidak bisa diaktifkan lagi (catat ulang kalau perlu).</p>
                <label class="form-label fw-semibold" for="bAlasan">Alasan pembatalan</label>
                <input type="text" id="bAlasan" name="alasan" maxlength="255" class="form-control" required placeholder="Contoh: salah input jumlah">
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Kembali</button><button type="submit" class="btn btn-danger">Batalkan Catatan</button></div>
        </form>
    </div>
</div>

<script>
    (function () {
        // Jumlah bertitik ribuan
        var j = document.getElementById('dJumlah');
        j.addEventListener('input', function () { var a = j.value.replace(/\D/g, ''); j.value = a ? Number(a).toLocaleString('id-ID') : ''; });

        // Pilihan kategori mengikuti jenis (biaya / pemasukan)
        var sel = document.getElementById('dKategori');
        function sesuaikan() {
            var arah = document.querySelector('input[name=arah]:checked').value, pertama = null;
            Array.prototype.forEach.call(sel.options, function (o) {
                var cocok = o.dataset.arah === arah;
                o.hidden = !cocok; o.disabled = !cocok;
                if (cocok && !pertama) pertama = o;
            });
            if (sel.selectedOptions[0] && sel.selectedOptions[0].disabled) { sel.value = pertama ? pertama.value : ''; }
        }
        document.querySelectorAll('input[name=arah]').forEach(function (r) { r.addEventListener('change', sesuaikan); });
        sesuaikan();

        // Tombol Batalkan
        document.querySelectorAll('[data-batal]').forEach(function (b) {
            b.addEventListener('click', function () {
                document.getElementById('formBatal').action = b.dataset.batal;
                document.getElementById('bNama').textContent = b.dataset.nama;
                document.getElementById('bAlasan').value = '';
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalBatal')).show();
            });
        });

        // Tab dan pencarian di halaman
        var tab = '', baris = Array.prototype.slice.call(document.querySelectorAll('tbody tr[data-tab]'));
        function terapkan() {
            var q = document.getElementById('cari').value.trim().toLowerCase(), tampil = 0;
            baris.forEach(function (r) {
                var ok = (tab === '' || r.dataset.tab === tab) && (!q || r.dataset.teks.indexOf(q) !== -1);
                r.style.display = ok ? '' : 'none'; if (ok) tampil++;
            });
            document.querySelector('tr.kosong').style.display = tampil ? 'none' : '';
            document.querySelectorAll('#tabDana [data-filter]').forEach(function (t) {
                var f = t.dataset.filter;
                t.querySelector('.badge').textContent = baris.filter(function (r) { return f === '' || r.dataset.tab === f; }).length;
                t.classList.toggle('active', f === tab);
            });
        }
        document.querySelectorAll('#tabDana [data-filter]').forEach(function (t) { t.addEventListener('click', function () { tab = t.dataset.filter; terapkan(); }); });
        document.getElementById('cari').addEventListener('input', terapkan);
        terapkan();

        @if ($bukaTambah) window.addEventListener('load', function () { bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTambah')).show(); }); @endif
    })();
</script>
@endsection
