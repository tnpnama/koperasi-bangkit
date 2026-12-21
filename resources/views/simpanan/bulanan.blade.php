@extends('layouts.app')

@section('title', 'Input Simpanan Bulanan')
@section('subtitle', 'Rekap potong gaji bulanan: simpanan wajib, SHR, dan cicilan pinjaman')

@section('content')
@php
    $namaBulan = config('koperasi.nama_bulan');
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $bisaSimpan = ! $masaDepan && $jumlah['bisa_diubah'] > 0;
@endphp

<style>
    /* Halaman ini tidak ikut ter-scroll di layar lebar: hanya daftar anggota yang bergulir */
    .area-bulanan { display: flex; flex-direction: column; gap: 10px; }
    .area-bulanan .kartu-stat { padding: 10px 16px; }
    .area-bulanan .kartu-stat .angka { font-size: 1.6rem; }
    .area-bulanan .kartu-stat .label { font-size: 14px; }
    .area-bulanan .kartu-stat .ikon { font-size: 1.6rem; top: 10px; }
    .panel-tabel { display: flex; flex-direction: column; flex: 1; min-height: 0; }
    .gulung-tabel { flex: 1; min-height: 0; overflow: auto; }
    .gulung-tabel thead th { position: sticky; top: 0; z-index: 2; box-shadow: 0 1px 0 var(--garis); white-space: nowrap; }
    .bilah-simpan { border-top: 1px solid var(--garis); background: #fff; }
    .tab-bulanan .nav-link { color: #555; font-weight: 600; font-size: 14px; padding: .4rem .7rem; }
    .gulung-tabel td { padding-top: 6px; padding-bottom: 6px; }
    .tab-bulanan .nav-link.active { color: var(--ungu); border-bottom-color: #fff; }
    .input-shr { width: 110px; text-align: right; }
    tr.terkunci td { background: #f7f7fa; color: #555; }
    @media (min-width: 992px) {
        .area-bulanan { height: calc(100vh - 158px); min-height: 520px; }
    }
    @media (max-width: 991.98px) {
        .gulung-tabel { max-height: 65vh; }
    }
</style>

<div class="area-bulanan">

    @if (session('sukses')) <div class="alert alert-success py-2 mb-0">{{ session('sukses') }}</div> @endif
    @if (session('error')) <div class="alert alert-danger py-2 mb-0">{{ session('error') }}</div> @endif
    @if ($masaDepan)
        <div class="alert alert-warning py-2 mb-0">Periode ini belum berjalan, jadi belum bisa diinput.</div>
    @endif

    {{-- ===== Pemilih periode ===== --}}
    <form method="GET" class="d-flex flex-wrap align-items-center gap-2" id="formPeriode">
        @if ($sebelumnya)
            <a href="{{ route('admin.simpanan-bulanan.index', ['bulan' => $sebelumnya[0], 'tahun' => $sebelumnya[1]]) }}"
               class="btn btn-outline-dark" title="Bulan sebelumnya" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></a>
        @else
            <button type="button" class="btn btn-outline-dark" disabled aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></button>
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
        <noscript><button type="submit" class="btn btn-dark">Tampilkan</button></noscript>

        @if ($berikutnya)
            <a href="{{ route('admin.simpanan-bulanan.index', ['bulan' => $berikutnya[0], 'tahun' => $berikutnya[1]]) }}"
               class="btn btn-outline-dark" title="Bulan berikutnya" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></a>
        @else
            <button type="button" class="btn btn-outline-dark" disabled aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></button>
        @endif
    </form>

    {{-- ===== Ringkasan ===== --}}
    <div>
        <div class="row g-3 mb-2">
            <div class="col-6 col-lg-3">
                <div class="kartu-stat" style="--c: var(--hijau)">
                    <i class="bi bi-lock-fill ikon"></i>
                    <div class="label">Lunas (terkunci)</div>
                    <div class="angka">{{ $jumlah['lunas'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kartu-stat" style="--c: var(--nila)">
                    <i class="bi bi-pencil-square ikon"></i>
                    <div class="label">Belum disimpan</div>
                    <div class="angka">{{ $jumlah['draft'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kartu-stat" style="--c: var(--oranye)">
                    <i class="bi bi-hourglass-split ikon"></i>
                    <div class="label">Belum dibayar</div>
                    <div class="angka">{{ $jumlah['belum'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="kartu-stat" style="--c: var(--ungu)">
                    <i class="bi bi-cash-stack ikon"></i>
                    <div class="label">Sudah terkumpul</div>
                    <div class="angka" style="font-size:1.35rem; padding-top:6px">{{ $rp($jumlah['terkumpul']) }}</div>
                </div>
            </div>
        </div>
        <div class="progress" style="height:8px" role="progressbar" aria-label="Anggota yang sudah lunas"
             aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar" style="width: {{ $persen }}%; background: var(--hijau)"></div>
        </div>
        <small class="text-muted">{{ $persen }}% anggota sudah lunas ({{ $jumlah['lunas'] }} dari {{ $jumlah['total'] }})</small>
    </div>

    {{-- ===== Daftar anggota ===== --}}
    <form method="POST" action="{{ route('admin.simpanan-bulanan.simpan') }}" id="formBulanan" class="panel-dash panel-tabel" style="height:auto">
        @csrf
        <input type="hidden" name="bulan" value="{{ $bulan }}">
        <input type="hidden" name="tahun" value="{{ $tahun }}">

        <div class="p-3 pb-0 d-flex flex-wrap gap-2 align-items-center">
            <ul class="nav nav-tabs tab-bulanan flex-grow-1 border-0 flex-nowrap" id="tabStatus" style="overflow-x:auto">
                <li class="nav-item"><button type="button" class="nav-link active" data-filter="semua">Semua <span class="pill pill-biru ms-1">{{ $jumlah['total'] }}</span></button></li>
                <li class="nav-item"><button type="button" class="nav-link" data-filter="draft">Belum disimpan <span class="pill pill-abu ms-1">{{ $jumlah['draft'] }}</span></button></li>
                <li class="nav-item"><button type="button" class="nav-link" data-filter="belum">Belum dibayar <span class="pill pill-belum ms-1">{{ $jumlah['belum'] }}</span></button></li>
                <li class="nav-item"><button type="button" class="nav-link" data-filter="lunas">Lunas <span class="pill pill-lunas ms-1">{{ $jumlah['lunas'] }}</span></button></li>
            </ul>
            <input type="text" id="cariNama" class="form-control" style="width:280px; max-width:100%" placeholder="Cari nama anggota..." aria-label="Cari nama anggota">
        </div>

        <div class="px-3 py-2 small text-muted border-top border-bottom mt-2" style="background:#fafafa">
            <i class="bi bi-info-circle"></i>
            Hapus centang pada anggota yang <strong>belum membayar</strong>, lalu Simpan. Anggota yang sudah <strong>lunas tidak bisa diubah lagi</strong>.
            <a href="#infoBulanan" data-bs-toggle="collapse" class="ms-1" style="color:var(--ungu)">Selengkapnya</a>
            <div class="collapse mt-2" id="infoBulanan">
                <ul class="mb-0 ps-3">
                    <li>Bawaan: semua anggota tercentang. Anggota yang tidak dipotong gaji (misalnya pensiunan yang bayar tunai atau transfer) cukup dibiarkan tanpa centang, lalu dicentang kembali nanti saat uangnya diterima.</li>
                    <li>Yang berstatus <em>Belum dibayar</em> masih bisa diubah. Yang <em>Lunas</em> terkunci dan tidak ada tombol pembatalan.</li>
                    <li>SHR bisa diisi per anggota dan otomatis mengikuti nominal bulan lalu.</li>
                    <li>
                        @if ($periodeIni)
                            Cicilan pinjaman <strong>Bulanan</strong> yang jatuh tempo (beserta denda) ikut dipotong dan otomatis tercatat saat anggota lunas.
                            Pinjaman Sebrakan dibayar lewat menu Pembayaran Cicilan.
                        @else
                            Cicilan pinjaman hanya diproses di bulan berjalan.
                        @endif
                    </li>
                </ul>
            </div>
        </div>

        <div class="gulung-tabel">
            <table class="table tabel-dash table-hover" id="tabelBulanan">
                <thead>
                    <tr>
                        <th style="width:44px"><input class="form-check-input" type="checkbox" id="cekSemua" title="Centang / hapus centang semua" aria-label="Centang semua anggota" @disabled(! $bisaSimpan)></th>
                        <th style="width:50px">No</th>
                        <th>Nama Anggota</th>
                        <th>Sim. Wajib</th>
                        <th>SHR</th>
                        <th>Cicilan Pinjaman</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($daftar as $i => $d)
                        <tr data-nama="{{ mb_strtolower($d->nama) }}" data-status="{{ $d->status }}" class="{{ $d->terkunci ? 'terkunci' : '' }}">
                            <td>
                                @if ($d->terkunci)
                                    <i class="bi bi-lock-fill text-muted" title="Sudah lunas, tidak bisa diubah lagi"></i>
                                @else
                                    <input class="form-check-input cek" type="checkbox" name="lunas[]" value="{{ $d->id }}"
                                           data-wajib="{{ $d->wajib }}" data-cicilan="{{ $d->cicilan }}"
                                           aria-label="Lunas: {{ $d->nama }}" @checked($d->dicentang) @disabled($masaDepan)>
                                @endif
                            </td>
                            <td>{{ $i + 1 }}</td>
                            <td>
                                {{ $d->nama }}
                                @unless ($d->aktif) <span class="badge text-bg-secondary ms-1">nonaktif</span> @endunless
                            </td>
                            <td>{{ $rp($d->wajib) }}</td>
                            <td>
                                @if ($d->terkunci || $masaDepan)
                                    {{ $rp($d->shr) }}
                                @else
                                    <div class="input-group input-group-sm" style="width:150px">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" inputmode="numeric" autocomplete="off" class="form-control input-shr shr"
                                               name="shr[{{ $d->id }}]" value="{{ number_format($d->shr, 0, ',', '.') }}"
                                               aria-label="SHR {{ $d->nama }}">
                                    </div>
                                @endif
                            </td>
                            <td class="{{ $d->denda > 0 ? 'text-danger' : '' }}" @if ($d->denda > 0) title="Termasuk denda {{ $rp($d->denda) }}" @endif>
                                {{ $d->cicilan > 0 ? $rp($d->cicilan) : '-' }}
                            </td>
                            <td class="total-baris fw-semibold" data-total="{{ $d->total }}">{{ $rp($d->total) }}</td>
                            <td>
                                @if ($d->status === 'lunas')
                                    <span class="pill pill-lunas">Lunas</span>
                                @elseif ($d->status === 'belum')
                                    <span class="pill pill-belum">Belum dibayar</span>
                                @else
                                    <span class="pill pill-abu">Belum disimpan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada anggota aktif.</td></tr>
                    @endforelse
                    <tr id="barisKosong" style="display:none"><td colspan="8" class="text-center text-muted py-4">Tidak ada anggota yang cocok.</td></tr>
                </tbody>
            </table>
        </div>

        <div class="bilah-simpan p-3 d-flex flex-wrap align-items-center gap-3">
            <span class="small text-muted">
                @if ($jumlah['bisa_diubah'] > 0)
                    Dicentang <strong id="hitungCentang" class="text-dark">0</strong> dari {{ $jumlah['bisa_diubah'] }} anggota yang masih bisa diubah
                    &bull; Total <strong id="totalCentang" class="text-dark">Rp 0</strong>
                @else
                    Semua anggota sudah lunas untuk {{ $namaBulan[$bulan] }} {{ $tahun }}.
                @endif
            </span>
            <button type="button" class="tb tb-ungu ms-auto" id="tombolSimpan" data-bs-toggle="modal" data-bs-target="#modalSimpan" @disabled(! $bisaSimpan)>
                <i class="bi bi-save"></i> Simpan
            </button>
        </div>
    </form>
</div>

{{-- ===== Ringkasan sebelum disimpan ===== --}}
<div class="modal fade" id="modalSimpan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Simpan simpanan {{ $namaBulan[$bulan] }} {{ $tahun }}?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <ul class="list-unstyled mb-3">
                    <li class="d-flex justify-content-between py-1"><span>Dicatat lunas</span><strong id="mLunas">0</strong></li>
                    <li class="d-flex justify-content-between py-1"><span>Belum dibayar</span><strong id="mBelum">0</strong></li>
                    <li class="d-flex justify-content-between py-1 border-top"><span>Total yang dicatat lunas</span><strong id="mTotal">Rp 0</strong></li>
                </ul>
                @if ($periodeIni)
                    <p class="small text-muted mb-2">Cicilan pinjaman Bulanan anggota yang lunas ikut tercatat sebagai pembayaran potong gaji.</p>
                @endif
                <div class="alert alert-warning py-2 small mb-0">
                    <i class="bi bi-exclamation-triangle"></i>
                    Setelah disimpan, anggota yang berstatus lunas <strong>tidak bisa diubah lagi</strong>. Periksa nominal SHR dan centangnya sekali lagi.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Periksa lagi</button>
                <button type="submit" form="formBulanan" class="tb tb-ungu" id="tombolYa"><i class="bi bi-check-lg"></i> Ya, simpan</button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        var form = document.getElementById('formBulanan');
        var baris = Array.prototype.slice.call(document.querySelectorAll('#tabelBulanan tbody tr[data-status]'));
        var cek = Array.prototype.slice.call(document.querySelectorAll('.cek'));
        var filterAktif = 'semua';

        function angka(teks) { return parseInt(String(teks).replace(/\D/g, ''), 10) || 0; }
        function rupiah(n) { return 'Rp ' + n.toLocaleString('id-ID'); }

        // Total satu baris = wajib + SHR (yang sedang diketik) + cicilan
        function totalBaris(c) {
            var tr = c.closest('tr');
            var input = tr.querySelector('.shr');
            return parseInt(c.dataset.wajib, 10) + (input ? angka(input.value) : 0) + parseInt(c.dataset.cicilan, 10);
        }

        function hitung() {
            var n = 0, rp = 0;
            cek.forEach(function (c) {
                var t = totalBaris(c);
                c.closest('tr').querySelector('.total-baris').textContent = rupiah(t);
                if (c.checked) { n++; rp += t; }
            });
            var elN = document.getElementById('hitungCentang');
            if (elN) {
                elN.textContent = n;
                document.getElementById('totalCentang').textContent = rupiah(rp);
            }
            perbaruiTombolTandai();
            return { lunas: n, belum: cek.length - n, total: rp };
        }

        function terlihat(tr) { return tr.style.display !== 'none'; }

        function perbaruiTombolTandai() {
            var kotak = document.getElementById('cekSemua');
            if (!kotak) { return; }
            var dapat = cek.filter(function (c) { return !c.disabled && terlihat(c.closest('tr')); });
            var n = dapat.filter(function (c) { return c.checked; }).length;
            kotak.checked = dapat.length > 0 && n === dapat.length;
            kotak.indeterminate = n > 0 && n < dapat.length;
        }

        // Kotak di judul kolom: centang / hapus centang semua baris yang terlihat dan belum terkunci
        var kotakSemua = document.getElementById('cekSemua');
        if (kotakSemua) {
            kotakSemua.addEventListener('change', function () {
                var tandai = this.checked;
                cek.forEach(function (c) { if (!c.disabled && terlihat(c.closest('tr'))) { c.checked = tandai; } });
                hitung();
            });
        }

        cek.forEach(function (c) { c.addEventListener('change', hitung); });

        // Kolom SHR: tampil dengan titik ribuan
        document.querySelectorAll('.shr').forEach(function (el) {
            el.addEventListener('input', function () {
                var n = angka(el.value);
                el.value = el.value.replace(/\D/g, '') === '' ? '' : n.toLocaleString('id-ID');
                hitung();
            });
            el.addEventListener('blur', function () {
                if (el.value === '') { el.value = '0'; hitung(); }
            });
            el.addEventListener('focus', function () { el.select(); });
        });

        // Filter tab + pencarian nama
        function terapkanFilter() {
            var kata = document.getElementById('cariNama').value.toLowerCase().trim();
            var tampil = 0;
            baris.forEach(function (tr) {
                var cocok = (filterAktif === 'semua' || tr.dataset.status === filterAktif)
                         && tr.dataset.nama.indexOf(kata) !== -1;
                tr.style.display = cocok ? '' : 'none';
                if (cocok) { tampil++; }
            });
            var kosong = document.getElementById('barisKosong');
            if (kosong) { kosong.style.display = (baris.length > 0 && tampil === 0) ? '' : 'none'; }
            perbaruiTombolTandai();
        }

        document.querySelectorAll('#tabStatus .nav-link').forEach(function (tab) {
            tab.addEventListener('click', function () {
                document.querySelectorAll('#tabStatus .nav-link').forEach(function (t) { t.classList.remove('active'); });
                tab.classList.add('active');
                filterAktif = tab.dataset.filter;
                terapkanFilter();
            });
        });
        document.getElementById('cariNama').addEventListener('input', terapkanFilter);

        // Ringkasan di modal
        document.getElementById('modalSimpan').addEventListener('show.bs.modal', function () {
            var h = hitung();
            document.getElementById('mLunas').textContent = h.lunas;
            document.getElementById('mBelum').textContent = h.belum;
            document.getElementById('mTotal').textContent = rupiah(h.total);
            document.getElementById('tombolYa').disabled = false;
        });

        // Nominal SHR dikirim sebagai angka polos; cegah klik ganda
        form.addEventListener('submit', function () {
            document.querySelectorAll('.shr').forEach(function (el) { el.value = String(angka(el.value)); });
            document.getElementById('tombolYa').disabled = true;
        });

        // Enter di kolom SHR / pencarian tidak boleh langsung menyimpan
        form.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.tagName === 'INPUT' && e.target.type !== 'checkbox') { e.preventDefault(); }
        });

        hitung();
    })();
</script>
@endsection