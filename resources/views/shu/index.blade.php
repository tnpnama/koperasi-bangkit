@extends('layouts.app')

@section('title', 'Hitung SHU')
@section('subtitle', 'Sisa Hasil Usaha per anggota, dihitung dari RAT sebelumnya sampai RAT berikutnya')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $tgl = fn ($t) => $t ? $t->format('d/m/Y') : '-';
    $belumRp = $total['shu'] - $sudahBagi;
    $belumJumlah = count($baris) - $jumlahSudah;
    $superadmin = auth()->user()->isSuperadmin();
    $bukaTutup = $errors->has('tanggal_rat') || $errors->has('bulan_rat');
@endphp
@include('simpanan._gaya')

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif
@if ($errors->has('tanggal')) <div class="alert alert-danger py-2">{{ $errors->first('tanggal') }}</div> @endif

<div class="area-penuh">
    {{-- ===== Periode dan alur ===== --}}
    <div class="d-flex flex-wrap align-items-center gap-2">
        <select class="form-select w-auto" aria-label="Periode SHU" onchange="location.href='{{ route('admin.shu.index') }}?periode=' + this.value">
            @foreach ($semuaPeriode as $p)
                <option value="{{ $p->id }}" @selected($p->id === $periode->id)>{{ $p->nama }}{{ $p->ditutup() ? '' : ' (berjalan)' }}</option>
            @endforeach
        </select>
        <span class="badge text-bg-light border fs-6 fw-normal">
            {{ $periode->mulai->format('d/m/Y') }} s/d {{ $terkunci ? $periode->selesai->format('d/m/Y') : 'sekarang' }}
        </span>

        {{-- Tiga tahap: Sementara, Dikunci, Dibagikan --}}
        <div class="d-flex align-items-center gap-1 small ms-2">
            <span class="pill {{ ! $terkunci ? 'pill-belum' : 'pill-abu' }}">1 Sementara</span><i class="bi bi-chevron-right text-muted"></i>
            <span class="pill {{ $terkunci && $jumlahSudah === 0 ? 'pill-biru' : 'pill-abu' }}">2 Dikunci</span><i class="bi bi-chevron-right text-muted"></i>
            <span class="pill {{ $terkunci && $jumlahSudah > 0 ? 'pill-lunas' : 'pill-abu' }}">3 Dibagikan{{ $terkunci && $jumlahSudah > 0 ? ' (' . $jumlahSudah . '/' . count($baris) . ')' : '' }}</span>
        </div>

        <div class="ms-auto d-flex flex-wrap gap-2">
            <a href="{{ route('admin.laporan.shu', ['periode' => $periode->id]) }}" target="_blank" class="btn btn-outline-dark"><i class="bi bi-printer"></i> Cetak</a>
            @if ($terkunci && $belumJumlah > 0)
                <button type="button" class="tb tb-ungu" id="btnBagiSemua"><i class="bi bi-cash-coin"></i> Bagikan Semua ({{ $belumJumlah }})</button>
            @endif
            @if (! $terkunci && $superadmin && $baris)
                <button type="button" class="tb tb-ungu" data-bs-toggle="modal" data-bs-target="#modalTutup"><i class="bi bi-lock"></i> Tutup Buku &amp; Kunci</button>
            @endif
            @if ($bisaBuka && $superadmin)
                <form method="POST" action="{{ route('admin.shu.buka', $periode) }}" onsubmit="return confirm('Buka kunci periode ini? Hasil dihitung ulang dari data terbaru dan perlu ditutup lagi.');">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger"><i class="bi bi-unlock"></i> Buka Kunci</button>
                </form>
            @endif
        </div>
    </div>

    @if ($terkunci)
        <div class="alert alert-success py-2 mb-0">
            <i class="bi bi-lock-fill"></i> <strong>Hasil resmi, sudah dikunci.</strong>
            Ditutup oleh {{ $periode->ditutup_oleh_nama }} pada {{ $periode->ditutup_pada->format('d/m/Y H:i') }}@if ($periode->tanggal_rat), RAT {{ $periode->tanggal_rat->format('d/m/Y') }}@endif.
            Rumus yang dipakai: {{ $persen['wajib'] }}% / {{ $persen['jasa'] }}% / {{ $persen['shr'] }}%.
        </div>
    @else
        <div class="alert alert-warning py-2 mb-0">
            <i class="bi bi-calculator"></i> <strong>Hitungan sementara.</strong> Angkanya ikut berubah kalau ada catatan baru.
            @if ($superadmin) Setelah RAT, tekan <strong>Tutup Buku &amp; Kunci</strong>. @else Penutupan periode dilakukan SuperAdmin setelah RAT. @endif
        </div>
    @endif

    @if ($peringatanJasa)
        <div class="alert alert-warning py-2 mb-0">
            <i class="bi bi-exclamation-triangle"></i> Total SHU ({{ $rp($total['shu']) }}) lebih besar dari jasa pinjaman yang terkumpul ({{ $rp($total['jasa']) }}).
            Ini wajar kalau rumusnya memang begitu, tetapi pastikan dana koperasi cukup (lihat Kas di Neraca).
        </div>
    @endif

    <div class="row g-2">
        @foreach ([
            ['Penerima SHU', $total['anggota'] . ' anggota', 'bi-people-fill', 'var(--nila)'],
            ['Total SHU', $rp($total['shu']), 'bi-cash-stack', 'var(--ungu)'],
            ['Sudah Dibagikan', $rp($sudahBagi), 'bi-check2-circle', 'var(--hijau)'],
            ['Belum Dibagikan', $rp($belumRp), 'bi-hourglass-split', 'var(--oranye)'],
        ] as [$jdl, $nilai, $ikon, $warna])
            <div class="col-6 col-xl-3">
                <div class="kartu-stat" style="--c: {{ $warna }}">
                    <i class="bi {{ $ikon }} ikon"></i>
                    <div class="label">{{ $jdl }}</div>
                    <div class="angka">{{ $nilai }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="d-flex flex-wrap gap-2">
        <input type="search" id="cari" class="form-control" style="width:260px; max-width:100%" placeholder="Cari nama anggota..." aria-label="Cari nama anggota">
    </div>

    <div class="panel-dash panel-tabel">
        @if ($terkunci)
            <ul class="nav nav-tabs tab-simpanan px-3 pt-2" id="tabShu">
                @foreach (['' => 'Semua', 'belum' => 'Belum Dibagikan', 'sudah' => 'Sudah Dibagikan'] as $k => $v)
                    <li class="nav-item"><button type="button" class="nav-link {{ $k === '' ? 'active' : '' }}" data-filter="{{ $k }}">{{ $v }} <span class="badge text-bg-light"></span></button></li>
                @endforeach
            </ul>
        @else
            <div class="judul"><span>SHU per Anggota (sementara)</span></div>
        @endif
        <div class="gulung-tabel">
            <table class="table tabel-dash table-hover mb-0">
                <thead><tr>
                    <th style="width:50px">No</th><th>Nama</th>
                    <th class="text-end">Simpanan Wajib</th><th class="text-end">Jasa Pinjaman</th><th class="text-end">SHR</th><th class="text-end">SHU Diterima</th>
                    @if ($terkunci) <th>Status</th><th class="text-end">Aksi</th> @endif
                </tr></thead>
                <tbody>
                    @foreach ($baris as $i => $b)
                        <tr data-nama="{{ mb_strtolower($b['nama']) }}" data-tab="{{ $b['dibagikan'] ? 'sudah' : 'belum' }}">
                            <td class="no">{{ $i + 1 }}</td>
                            <td>{{ $b['nama'] }} @if ($b['status'] !== 'aktif') <span class="badge text-bg-secondary">Nonaktif</span> @endif</td>
                            <td class="text-end text-nowrap">{{ $rp($b['wajib']) }}</td>
                            <td class="text-end text-nowrap">{{ $rp($b['jasa']) }}</td>
                            <td class="text-end text-nowrap">{{ $rp($b['shr']) }}</td>
                            <td class="text-end text-nowrap fw-bold">{{ $rp($b['shu']) }}</td>
                            @if ($terkunci)
                                <td>
                                    @if ($b['dibagikan'])
                                        <span class="pill pill-lunas">Dibagikan</span>
                                        <div class="small text-muted">{{ $tgl($b['tanggal_bagi']) }}, SHR kembali {{ $rp($b['shr_kembali']) }}</div>
                                    @else
                                        <span class="pill pill-belum">Belum</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @unless ($b['dibagikan'])
                                        <button type="button" class="btn btn-dark btn-sm py-0" data-bagi="{{ route('admin.shu.bagikan', $b['id']) }}" data-nama="{{ $b['nama'] }}" data-shu="{{ $rp($b['shu']) }}" data-shr="{{ $rp($b['shr']) }}">Bagikan</button>
                                    @endunless
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    <tr class="kosong"><td colspan="8" class="text-center text-muted py-4">Belum ada simpanan wajib, SHR, atau pembayaran pinjaman pada periode ini.</td></tr>
                </tbody>
            </table>
            <div class="px-3 py-2 d-flex justify-content-end gap-4 fw-bold small position-sticky bottom-0" style="background:#f5f5fa; border-top:1px solid var(--garis)">
                <span>TOTAL</span><span>Wajib {{ $rp($total['wajib']) }}</span><span>Jasa {{ $rp($total['jasa']) }}</span><span>SHR {{ $rp($total['shr']) }}</span><span>SHU {{ $rp($total['shu']) }}</span>
            </div>
        </div>
    </div>
</div>

<div class="small text-muted mt-2">
    <strong>SHU = (Simpanan Wajib × {{ $persen['wajib'] }}%) + (Jasa Pinjaman × {{ $persen['jasa'] }}%) + (SHR × {{ $persen['shr'] }}%).</strong>
    Dihitung dari catatan sepanjang periode (bulan RAT ikut periode lama). Simpanan Pokok dan Lainnya tidak ikut. Pembagian jasa dan pokok dalam cicilan adalah perkiraan.
    Saat <em>Dibagikan</em>, SHU dan pengembalian SHR dicatat sebagai uang keluar, sehingga Kas di Neraca berkurang.
</div>

{{-- ===== Tutup Buku ===== --}}
@if ($superadmin && ! $terkunci)
<div class="modal fade" id="modalTutup" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.shu.tutup') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Tutup Buku &amp; Kunci SHU</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                @if ($bukaTutup) <div class="alert alert-danger py-2">@foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach</div> @endif
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="tRat">Tanggal RAT</label>
                    <input type="date" id="tRat" name="tanggal_rat" class="form-control" value="{{ old('tanggal_rat', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Setoran dan pembayaran di bulan RAT masuk ke</label>
                    <div class="form-check"><input class="form-check-input" type="radio" name="bulan_rat" id="bLama" value="lama" @checked(old('bulan_rat', 'lama') === 'lama')><label class="form-check-label" for="bLama">Periode lama (bawaan)</label></div>
                    <div class="form-check"><input class="form-check-input" type="radio" name="bulan_rat" id="bBaru" value="baru" @checked(old('bulan_rat') === 'baru')><label class="form-check-label" for="bBaru">Periode baru</label></div>
                    <div class="form-text">Setoran Wajib dan SHR dicatat per bulan, jadi batas periode selalu di pergantian bulan.</div>
                </div>
                <div class="alert alert-warning small mb-0">Setelah dikunci, angka tidak berubah lagi dan periode baru langsung dimulai. Rumus ({{ $persen['wajib'] }}% / {{ $persen['jasa'] }}% / {{ $persen['shr'] }}%) disalin ke periode ini.</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button><button type="submit" class="tb tb-ungu">Tutup Buku &amp; Kunci</button></div>
        </form>
    </div>
</div>
@endif

{{-- ===== Bagikan ===== --}}
@if ($terkunci)
<div class="modal fade" id="modalBagi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content" id="formBagi">
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="judulBagi">Bagikan SHU</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <div id="isiBagi" class="small mb-3"></div>
                <label class="form-label fw-semibold" for="tglBagi">Tanggal diserahkan</label>
                <input type="date" id="tglBagi" name="tanggal" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                <div class="form-text">SHU dan pengembalian SHR dicatat sebagai uang keluar pada tanggal ini. Pembagian tidak bisa dibatalkan dari sini.</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button><button type="submit" class="tb tb-ungu">Ya, catat dibagikan</button></div>
        </form>
    </div>
</div>
@endif

<script>
    (function () {
        // Tombol Bagikan (satu anggota) dan Bagikan Semua
        var form = document.getElementById('formBagi');
        function bukaBagi(judul, html, aksi) {
            form.action = aksi;
            document.getElementById('judulBagi').textContent = judul;
            document.getElementById('isiBagi').innerHTML = html;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalBagi')).show();
        }
        document.querySelectorAll('[data-bagi]').forEach(function (b) {
            b.addEventListener('click', function () {
                var h = document.createElement('div');
                h.innerHTML = '<div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">Anggota</span><strong></strong></div>'
                    + '<div class="d-flex justify-content-between py-1 border-bottom"><span class="text-muted">SHU</span><strong></strong></div>'
                    + '<div class="d-flex justify-content-between py-1"><span class="text-muted">SHR (sampai saldo)</span><strong></strong></div>';
                var v = h.querySelectorAll('strong'); v[0].textContent = b.dataset.nama; v[1].textContent = b.dataset.shu; v[2].textContent = b.dataset.shr;
                bukaBagi('Bagikan SHU', h.innerHTML, b.dataset.bagi);
            });
        });
        @if ($terkunci && $belumJumlah > 0)
        document.getElementById('btnBagiSemua').addEventListener('click', function () {
            bukaBagi('Bagikan SHU ke {{ $belumJumlah }} anggota',
                '<p class="mb-0">Total SHU yang akan dicatat dibagikan: <strong>{{ $rp($belumRp) }}</strong>, ditambah pengembalian SHR masing-masing anggota.</p>',
                @json(route('admin.shu.bagikan-semua', $periode)));
        });
        @endif

        // Tab dan pencarian
        var tab = '', baris = Array.prototype.slice.call(document.querySelectorAll('tbody tr[data-nama]'));
        function terapkan() {
            var q = document.getElementById('cari').value.trim().toLowerCase(), tampil = 0;
            baris.forEach(function (r) {
                var ok = (tab === '' || r.dataset.tab === tab) && (!q || r.dataset.nama.indexOf(q) !== -1);
                r.style.display = ok ? '' : 'none';
                if (ok) { tampil++; r.querySelector('.no').textContent = tampil; }
            });
            document.querySelector('tr.kosong').style.display = tampil ? 'none' : '';
            document.querySelectorAll('#tabShu [data-filter]').forEach(function (t) {
                var f = t.dataset.filter;
                t.querySelector('.badge').textContent = baris.filter(function (r) { return f === '' || r.dataset.tab === f; }).length;
                t.classList.toggle('active', f === tab);
            });
        }
        document.querySelectorAll('#tabShu [data-filter]').forEach(function (t) { t.addEventListener('click', function () { tab = t.dataset.filter; terapkan(); }); });
        document.getElementById('cari').addEventListener('input', terapkan);
        terapkan();

        @if ($bukaTutup) window.addEventListener('load', function () { bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTutup')).show(); }); @endif
    })();
</script>
@endsection
