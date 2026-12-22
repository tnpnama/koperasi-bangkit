@extends('layouts.app')

@section('title', 'Riwayat Dana Koperasi')
@section('subtitle', 'Uang masuk dan keluar koperasi, beserta sumbernya')

@section('content')
@include('neraca._tab', ['aktif' => 'riwayat'])
@php
    $rp = fn ($n) => ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
    $strip = fn ($n) => $n ? $rp($n) : '-';
    $namaBulan = config('koperasi.nama_bulan');
    $kat = \App\Support\Keuangan::KATEGORI;
    $per = $ringkas['per'];
    $adaFilter = $arah || $kategori || $cari !== '' || request()->boolean('rinci');
@endphp
<style>
    .panel-dash { height: auto; }
    .tabel-dana td:last-child, .tabel-dana th:last-child { text-align: right; white-space: nowrap; }
    .tabel-dana .sub td { font-size: 13px; color: #666; }
    .tabel-dana .sub td:first-child { padding-left: 28px; }
    .tabel-dana .total td { font-weight: 700; background: #f4f4f8; }
</style>

{{-- ===== Pilihan periode dan penyaring ===== --}}
<form method="GET" class="row g-2 mb-3 align-items-end">
    <div class="col-6 col-md-auto">
        <label class="form-label fw-bold small mb-1">Bulan</label>
        <select name="bulan" class="form-select">
            @foreach ($namaBulan as $n => $nm)
                <option value="{{ $n }}" @selected($n === $bulan)>{{ $nm }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <label class="form-label fw-bold small mb-1">Tahun</label>
        <select name="tahun" class="form-select">
            @foreach ($daftarTahun as $th)
                <option value="{{ $th }}" @selected($th === $tahun)>{{ $th }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <label class="form-label fw-bold small mb-1">Arah</label>
        <select name="arah" class="form-select">
            <option value="">Masuk dan keluar</option>
            <option value="masuk" @selected($arah === 'masuk')>Dana masuk</option>
            <option value="keluar" @selected($arah === 'keluar')>Dana keluar</option>
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <label class="form-label fw-bold small mb-1">Sumber / tujuan</label>
        <select name="kategori" class="form-select">
            <option value="">Semua</option>
            @foreach (['masuk' => 'Dana masuk', 'keluar' => 'Dana keluar'] as $a => $judulGrup)
                <optgroup label="{{ $judulGrup }}">
                    @foreach ($kat as $kode => [$namaKat, $arahKat])
                        @if ($arahKat === $a)
                            <option value="{{ $kode }}" @selected($kategori === $kode)>{{ $namaKat }}</option>
                        @endif
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    </div>
    <div class="col-12 col-md">
        <label class="form-label fw-bold small mb-1">Cari</label>
        <input type="text" name="cari" value="{{ $cari }}" class="form-control" placeholder="Nama anggota atau keterangan...">
    </div>
    <div class="col-12 col-md-auto d-flex flex-wrap align-items-center gap-2">
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="rinci" value="1" id="rinci" @checked(request()->boolean('rinci'))>
            <label class="form-check-label small" for="rinci">Rinci per anggota</label>
        </div>
        <button type="submit" class="btn btn-dark">Tampilkan</button>
        @if ($adaFilter)
            <a href="{{ route('admin.neraca.riwayat', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

{{-- ===== 4 kartu ===== --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--nila)">
            <i class="bi bi-box-arrow-in-right ikon"></i>
            <div class="label">Saldo Awal</div>
            <div class="angka" style="font-size:1.7rem">{{ $rp($saldoAwal) }}</div>
            <div class="ket text-muted">
                Kas per {{ $tglAwalKas->format('d/m/Y') }}@if ($modal > 0), termasuk modal awal @endif
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--hijau)">
            <i class="bi bi-arrow-down-circle ikon"></i>
            <div class="label">Dana Masuk</div>
            <div class="angka" style="font-size:1.7rem">{{ $rp($ringkas['masuk']) }}</div>
            <div class="ket text-muted">{{ $namaBulan[$bulan] }} {{ $tahun }}</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--oranye)">
            <i class="bi bi-arrow-up-circle ikon"></i>
            <div class="label">Dana Keluar</div>
            <div class="angka" style="font-size:1.7rem">{{ $rp($ringkas['keluar']) }}</div>
            <div class="ket text-muted">{{ $namaBulan[$bulan] }} {{ $tahun }}</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kartu-stat" style="--c: var(--ungu)">
            <i class="bi bi-wallet2 ikon"></i>
            <div class="label">Saldo Akhir</div>
            <div class="angka" style="font-size:1.7rem">{{ $rp($saldoAkhir) }}</div>
            <div class="ket text-muted">Sama dengan Kas di Neraca</div>
        </div>
    </div>
</div>

@if ($selisih !== 0)
    <div class="alert alert-danger py-2">
        <i class="bi bi-exclamation-triangle-fill"></i>
        Saldo akhir belum cocok dengan hitungan masuk dan keluar (selisih {{ $rp($selisih) }}). Mohon laporkan ke pembuat sistem.
    </div>
@endif

{{-- ===== Ringkasan per sumber ===== --}}
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="panel-dash">
            <div class="judul"><span>Dana Masuk dari Mana</span></div>
            <table class="table tabel-dash tabel-dana mb-0">
                <thead><tr><th>Sumber</th><th>Jumlah</th></tr></thead>
                <tbody>
                    @foreach (['setor_pokok', 'setor_wajib', 'setor_shr', 'setor_sukarela'] as $k)
                        <tr><td>{{ $kat[$k][0] }}</td><td>{{ $strip($per[$k]) }}</td></tr>
                    @endforeach
                    <tr><td>Pemasukan Lain</td><td>{{ $strip($per['masuk_lain']) }}</td></tr>
                    <tr><td>Pembayaran Pinjaman</td><td>{{ $strip($per['bayar_pinjaman']) }}</td></tr>
                    <tr class="sub"><td>Pokok yang kembali (perkiraan)</td><td>{{ $strip($ringkas['pokok']) }}</td></tr>
                    <tr class="sub"><td>Jasa (perkiraan)</td><td>{{ $strip($ringkas['jasa']) }}</td></tr>
                    <tr class="sub"><td>Denda</td><td>{{ $strip($ringkas['denda']) }}</td></tr>
                    <tr class="total"><td>Total Dana Masuk</td><td>{{ $rp($ringkas['masuk']) }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-dash">
            <div class="judul"><span>Dana Keluar untuk Apa</span></div>
            <table class="table tabel-dash tabel-dana mb-0">
                <thead><tr><th>Tujuan</th><th>Jumlah</th></tr></thead>
                <tbody>
                    <tr><td>Pencairan Pinjaman</td><td>{{ $strip($per['cair_pinjaman']) }}</td></tr>
                    <tr><td>Biaya Operasional</td><td>{{ $strip($per['biaya']) }}</td></tr>
                    <tr><td>Pembagian SHU</td><td>{{ $strip($per['bagi_shu']) }}</td></tr>
                    @foreach (['tarik_pokok', 'tarik_wajib', 'tarik_shr', 'tarik_sukarela'] as $k)
                        <tr><td>{{ $kat[$k][0] }}</td><td>{{ $strip($per[$k]) }}</td></tr>
                    @endforeach
                    <tr class="total"><td>Total Dana Keluar</td><td>{{ $rp($ringkas['keluar']) }}</td></tr>
                    <tr class="total">
                        <td>Selisih bulan ini (masuk − keluar)</td>
                        <td class="{{ $ringkas['masuk'] - $ringkas['keluar'] < 0 ? 'text-danger' : 'text-success' }}">{{ $rp($ringkas['masuk'] - $ringkas['keluar']) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ===== Daftar transaksi ===== --}}
<div class="panel-dash">
    <div class="judul">
        <span>Rincian Transaksi</span>
        <span class="small text-muted fw-normal">{{ $halaman->total() }} baris</span>
    </div>

    <div class="table-responsive">
        <table class="table tabel-dash table-hover">
            <thead>
                <tr>
                    <th>Tanggal</th><th>Sumber / Tujuan</th><th>Anggota</th><th>Cara</th>
                    <th class="text-end">Masuk</th><th class="text-end">Keluar</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($halaman as $e)
                    <tr>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($e['tanggal'])->format('d/m/Y') }}</td>
                        <td>
                            <span class="pill {{ $e['arah'] === 'masuk' ? 'pill-lunas' : 'pill-telat' }}">{{ $kat[$e['kategori']][0] }}</span>
                            <div class="small text-muted mt-1">{{ $e['ket'] }}</div>
                        </td>
                        <td>
                            @if (! empty($e['url']))
                                <a href="{{ $e['url'] }}" class="text-decoration-none">{{ $e['nama'] }}</a>
                            @else
                                {{ $e['nama'] }}
                            @endif
                        </td>
                        <td>{{ $e['via'] ?? '-' }}</td>
                        <td class="text-end fw-semibold text-success">{{ $e['arah'] === 'masuk' ? $rp($e['jumlah']) : '' }}</td>
                        <td class="text-end fw-semibold text-danger">{{ $e['arah'] === 'keluar' ? $rp($e['jumlah']) : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada transaksi pada periode atau penyaring ini.</td></tr>
                @endforelse
            </tbody>
            @if ($halaman->total() > 0)
                <tfoot>
                    <tr class="fw-bold" style="background:#f5f5fa">
                        <td colspan="4">JUMLAH (semua baris yang cocok, bukan hanya halaman ini)</td>
                        <td class="text-end text-success">{{ $strip($jumlahMasukTampil) }}</td>
                        <td class="text-end text-danger">{{ $strip($jumlahKeluarTampil) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center p-3 gap-2">
        <small class="text-muted">
            Menampilkan {{ $halaman->firstItem() ?? 0 }}–{{ $halaman->lastItem() ?? 0 }} dari {{ $halaman->total() }} baris
        </small>
        {{ $halaman->links('pagination::bootstrap-5') }}
    </div>
</div>

<div class="small text-muted mt-3">
    Simpanan Wajib dan SHR dicatat per bulan, jadi tanggalnya akhir bulan dan, bila tidak dirinci, digabung per jenis (centang
    <em>Rinci per anggota</em> untuk melihat satu per satu). Pembagian pembayaran pinjaman menjadi pokok dan jasa adalah perkiraan,
    dengan cara hitung yang sama seperti di Neraca.
</div>
@endsection