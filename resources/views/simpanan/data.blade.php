@extends('layouts.app')

@section('title', 'Data Simpanan')
@section('subtitle', 'Rekap simpanan seluruh anggota')

@section('content')
@php
    $namaBulan = config('koperasi.nama_bulan');
    $singkat = config('koperasi.jenis_singkat');
    $warna = ['pokok' => 'var(--nila)', 'wajib' => 'var(--hijau)', 'shr' => 'var(--oranye)', 'sukarela' => 'var(--biru)'];
    $ikon = ['pokok' => 'bi-bank', 'wajib' => 'bi-calendar-check', 'shr' => 'bi-gift', 'sukarela' => 'bi-piggy-bank'];
    $judulKolom = ['pokok' => 'Sim. Pokok', 'wajib' => 'Sim. Wajib', 'shr' => 'SHR', 'sukarela' => 'Sim. Lainnya'];
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $banyakJenis = count($jenisTampil) > 1;
@endphp
@include('simpanan._gaya')

<div class="area-penuh">

    <div class="row g-2">
        @foreach (['pokok', 'wajib', 'shr', 'sukarela'] as $j)
            <div class="col-6 col-xl-3">
                <div class="kartu-stat" style="--c: {{ $warna[$j] }}">
                    <i class="bi {{ $ikon[$j] }} ikon"></i>
                    <div class="label">Total {{ $judulKolom[$j] }}</div>
                    <div class="angka">{{ $rp($totalJenis[$j]) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <form method="GET" class="d-flex flex-wrap align-items-center gap-2" id="formPeriode">
        @if ($sebelumnya)
            <a href="{{ route('admin.simpanan-data.index', ['bulan' => $sebelumnya[0], 'tahun' => $sebelumnya[1], 'jenis' => $jenis]) }}"
               class="btn btn-outline-dark" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
        @endif
        <select name="bulan" class="form-select w-auto" aria-label="Bulan" onchange="this.form.submit()">
            @foreach ($namaBulan as $n => $nm)
                <option value="{{ $n }}" @selected($n === $bulan)>{{ $nm }}</option>
            @endforeach
        </select>
        <select name="tahun" class="form-select w-auto" aria-label="Tahun" onchange="this.form.submit()">
            @foreach ($daftarTahun as $th)
                <option value="{{ $th }}" @selected($th === $tahun)>{{ $th }}</option>
            @endforeach
        </select>
        @if ($berikutnya)
            <a href="{{ route('admin.simpanan-data.index', ['bulan' => $berikutnya[0], 'tahun' => $berikutnya[1], 'jenis' => $jenis]) }}"
               class="btn btn-outline-dark" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
        @endif
        <select name="jenis" class="form-select w-auto" aria-label="Jenis simpanan" onchange="this.form.submit()">
            <option value="">Semua Jenis</option>
            @foreach (config('koperasi.jenis_simpanan') as $kode => $nama)
                <option value="{{ $kode }}" @selected($jenis === $kode)>{{ $nama }}</option>
            @endforeach
        </select>
        <input type="search" id="cari" class="form-control" style="width:260px; max-width:100%" placeholder="Cari nama anggota..." aria-label="Cari nama anggota">
    </form>

    <div class="panel-dash panel-tabel">
        <ul class="nav nav-tabs tab-simpanan px-3 pt-2" role="tablist">
            <li class="nav-item"><button class="nav-link active" id="tabSaldo" type="button">Saldo Anggota <span class="badge text-bg-light" id="hitSaldo">{{ $daftar->count() }}</span></button></li>
            <li class="nav-item"><button class="nav-link" id="tabRiwayat" type="button">Riwayat Transaksi <span class="badge text-bg-light" id="hitRiwayat">{{ $riwayat->count() }}</span></button></li>
            <li class="ms-auto align-self-center small text-muted" id="catatan">Saldo per akhir {{ $namaBulan[$bulan] }} {{ $tahun }}</li>
            <li class="ms-3 align-self-center" id="saringTipe" style="display:none">
                <select id="tipe" class="form-select form-select-sm" aria-label="Tipe transaksi">
                    <option value="">Semua Tipe</option><option>Setoran</option><option>Penarikan</option>
                </select>
            </li>
        </ul>

        {{-- ===== Saldo anggota ===== --}}
        <div class="gulung-tabel" id="paneSaldo">
            <table class="table tabel-dash table-hover mb-0" id="tabelSaldo">
                <thead>
                    <tr>
                        <th style="width:50px">No</th>
                        <th class="bisa-urut" data-k="nama" data-tipe="teks">Nama Anggota<i class="bi bi-arrow-down-up"></i></th>
                        @foreach ($jenisTampil as $j)
                            <th class="bisa-urut text-end" data-k="{{ $j }}" data-tipe="angka">{{ $judulKolom[$j] }}<i class="bi bi-arrow-down-up"></i></th>
                        @endforeach
                        @if ($banyakJenis) <th class="bisa-urut text-end" data-k="total" data-tipe="angka">Total<i class="bi bi-arrow-down-up"></i></th> @endif
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftar as $d)
                        <tr data-nama="{{ mb_strtolower($d->nama) }}" data-total="{{ array_sum($d->saldo) }}"
                            @foreach ($jenisTampil as $j) data-{{ $j }}="{{ $d->saldo[$j] }}" @endforeach>
                            <td class="no"></td>
                            <td>
                                <a href="{{ route('admin.simpanan-data.show', $d->id) }}" class="text-decoration-none">{{ $d->nama }}</a>
                                @unless ($d->aktif)
                                    <span class="badge text-bg-warning ms-1" title="Akun nonaktif tetapi saldo belum ditarik">nonaktif, ada saldo</span>
                                @endunless
                            </td>
                            @foreach ($jenisTampil as $j)
                                <td class="text-end text-nowrap">{{ $rp($d->saldo[$j]) }}</td>
                            @endforeach
                            @if ($banyakJenis) <td class="text-end text-nowrap fw-semibold">{{ $rp(array_sum($d->saldo)) }}</td> @endif
                            <td class="text-end text-nowrap">
                                @if ($d->aktif)
                                    <a href="{{ route('admin.setoran.index', ['anggota' => $d->id]) }}" class="btn btn-outline-dark btn-sm py-0" title="Setor simpanan">Setor</a>
                                @endif
                                <a href="{{ route('admin.penarikan.index', ['anggota' => $d->id]) }}" class="btn btn-outline-dark btn-sm py-0" title="Tarik simpanan">Tarik</a>
                                <a href="{{ route('admin.simpanan-data.show', $d->id) }}" class="btn btn-dark btn-sm py-0">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($jenisTampil) + 4 }}" class="text-center text-muted py-4">Tidak ada data.</td></tr>
                    @endforelse
                    <tr id="saldoKosong" style="display:none"><td colspan="{{ count($jenisTampil) + 4 }}" class="text-center text-muted py-4">Tidak ada yang cocok.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="px-3 py-2 d-flex justify-content-between fw-bold small" id="jumlahSaldo" style="background:#f5f5fa; border-top:1px solid var(--garis)">
            <span>JUMLAH (yang ditampilkan)</span>
            <span id="jumlahNilai"></span>
        </div>

        {{-- ===== Riwayat transaksi ===== --}}
        <div class="gulung-tabel" id="paneRiwayat" style="display:none">
            <table class="table tabel-dash table-hover mb-0">
                <thead>
                    <tr><th>Tanggal</th><th>Nama</th><th>Jenis</th><th>Tipe</th><th class="text-end">Nominal</th><th>Keterangan</th><th>Dicatat Oleh</th></tr>
                </thead>
                <tbody>
                    @forelse ($riwayat as $r)
                        <tr data-nama="{{ mb_strtolower($r['nama']) }}" data-tipe="{{ $r['tipe'] }}">
                            <td class="text-nowrap">{{ $r['tgl'] }}</td>
                            <td><a href="{{ route('admin.simpanan-data.show', $r['user_id']) }}" class="text-decoration-none">{{ $r['nama'] }}</a></td>
                            <td>{{ $r['jenis'] }}</td>
                            <td><span class="pill {{ $r['tipe'] === 'Setoran' ? 'pill-lunas' : 'pill-telat' }}">{{ $r['tipe'] }}</span></td>
                            <td class="text-end text-nowrap fw-semibold {{ $r['tipe'] === 'Setoran' ? 'text-success' : 'text-danger' }}">{{ $r['tipe'] === 'Setoran' ? '+' : '-' }}{{ $rp($r['nominal']) }}</td>
                            <td>{{ $r['ket'] ?: '-' }}</td>
                            <td>{{ $r['oleh'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi pada {{ $namaBulan[$bulan] }} {{ $tahun }}.</td></tr>
                    @endforelse
                    <tr id="riwayatKosong" style="display:none"><td colspan="7" class="text-center text-muted py-4">Tidak ada yang cocok.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    var JENIS = @json($jenisTampil);
    var NAMA = @json($judulKolom);
    var banyak = JENIS.length > 1;
    var cari = document.getElementById('cari');
    var tipe = document.getElementById('tipe');
    var tabSaldo = document.getElementById('tabSaldo'), tabRiwayat = document.getElementById('tabRiwayat');
    var paneSaldo = document.getElementById('paneSaldo'), paneRiwayat = document.getElementById('paneRiwayat');
    var tbody = document.querySelector('#tabelSaldo tbody');
    var sedangRiwayat = false;
    var catatanAwal = document.getElementById('catatan').textContent;

    function rp(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); }

    function saring() {
        var kata = cari.value.trim().toLowerCase();
        var n = 0, jumlah = 0, nomor = 0;
        var barisSaldo = tbody.querySelectorAll('tr[data-nama]');
        barisSaldo.forEach(function (tr) {
            var ok = tr.dataset.nama.indexOf(kata) !== -1;
            tr.style.display = ok ? '' : 'none';
            if (ok) {
                n++; jumlah += Number(tr.dataset.total);
                tr.querySelector('.no').textContent = ++nomor;
            }
        });
        document.getElementById('hitSaldo').textContent = n;
        document.getElementById('saldoKosong').style.display = (barisSaldo.length && n === 0) ? '' : 'none';

        // Jumlah per jenis (kalau satu jenis saja, cukup satu angka)
        var teks = banyak
            ? JENIS.map(function (j) {
                var t = 0;
                barisSaldo.forEach(function (tr) { if (tr.style.display !== 'none') { t += Number(tr.dataset[j]); } });
                return NAMA[j] + ' ' + rp(t);
            }).join('  •  ') + '  •  Total ' + rp(jumlah)
            : rp(jumlah);
        document.getElementById('jumlahNilai').textContent = teks;

        var m = 0;
        var barisRiwayat = paneRiwayat.querySelectorAll('tbody tr[data-nama]');
        barisRiwayat.forEach(function (tr) {
            var ok = tr.dataset.nama.indexOf(kata) !== -1 && (!tipe.value || tr.dataset.tipe === tipe.value);
            tr.style.display = ok ? '' : 'none';
            if (ok) { m++; }
        });
        document.getElementById('hitRiwayat').textContent = m;
        document.getElementById('riwayatKosong').style.display = (barisRiwayat.length && m === 0) ? '' : 'none';
    }

    function tukar(riwayat) {
        sedangRiwayat = riwayat;
        tabSaldo.classList.toggle('active', !riwayat);
        tabRiwayat.classList.toggle('active', riwayat);
        paneSaldo.style.display = riwayat ? 'none' : '';
        document.getElementById('jumlahSaldo').style.setProperty('display', riwayat ? 'none' : 'flex', 'important');
        paneRiwayat.style.display = riwayat ? '' : 'none';
        document.getElementById('saringTipe').style.display = riwayat ? '' : 'none';
        document.getElementById('catatan').textContent = riwayat ? 'Transaksi pada {{ $namaBulan[$bulan] }} {{ $tahun }}' : catatanAwal;
    }
    tabSaldo.addEventListener('click', function () { tukar(false); });
    tabRiwayat.addEventListener('click', function () { tukar(true); });
    cari.addEventListener('input', saring);
    tipe.addEventListener('change', saring);
    cari.form.addEventListener('submit', function (e) { e.preventDefault(); });

    // Urut kolom dengan klik judul (klik lagi = kebalikan)
    var urut = { k: null, naik: true };
    document.querySelectorAll('#tabelSaldo th.bisa-urut').forEach(function (th) {
        th.addEventListener('click', function () {
            var k = th.dataset.k;
            urut.naik = urut.k === k ? !urut.naik : (th.dataset.tipe === 'teks');
            urut.k = k;
            var baris = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-nama]'));
            baris.sort(function (a, b) {
                var x = k === 'nama' ? a.dataset.nama : Number(a.dataset[k]);
                var y = k === 'nama' ? b.dataset.nama : Number(b.dataset[k]);
                var h = x < y ? -1 : (x > y ? 1 : 0);
                return urut.naik ? h : -h;
            });
            var penutup = document.getElementById('saldoKosong');
            baris.forEach(function (tr) { tbody.insertBefore(tr, penutup); });
            document.querySelectorAll('#tabelSaldo th.bisa-urut').forEach(function (t) {
                t.classList.toggle('aktif', t === th);
                t.querySelector('i').className = 'bi ' + (t === th ? (urut.naik ? 'bi-caret-up-fill' : 'bi-caret-down-fill') : 'bi-arrow-down-up');
                t.setAttribute('aria-sort', t === th ? (urut.naik ? 'ascending' : 'descending') : 'none');
            });
            saring();
        });
    });
    saring();
})();
</script>
@endsection