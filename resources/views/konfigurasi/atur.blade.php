@extends('layouts.app')

@section('title', 'Konfigurasi Sistem')
@section('subtitle', 'Nominal, aturan dasar, kategori, dan periode SHU')

@section('content')
@php
    // Grup di Konfigurasi::DAFTAR -> tab
    $petaTab = ['Identitas' => 'umum', 'Pengurus' => 'umum', 'Simpanan' => 'simpanan', 'Pinjaman' => 'pinjaman', 'Modal Koperasi' => 'keuangan', 'SHU' => 'shu'];
    $tabGrup = [
        'umum'      => ['Umum', 'bi-building', ['Identitas', 'Pengurus']],
        'simpanan'  => ['Simpanan', 'bi-wallet2', ['Simpanan']],
        'pinjaman'  => ['Pinjaman', 'bi-cash-stack', ['Pinjaman']],
        'keuangan'  => ['Keuangan', 'bi-bank', ['Modal Koperasi']],
        'shu'       => ['SHU & Periode', 'bi-calculator', ['SHU']],
        'kategori'  => ['Kategori Biaya', 'bi-tags', []],
        'riwayat'   => ['Riwayat Perubahan', 'bi-clock-history', []],
    ];

    // Tab yang dibuka: yang menyimpan kesalahan, atau yang tadi dipakai
    $tabAktif = session('tab');
    if (! $tabAktif && $errors->any()) {
        $kunciSalah = $errors->keys()[0] ?? null;
        $tabAktif = $kunciSalah === 'alasan' ? 'keuangan' : ($petaTab[\App\Support\Konfigurasi::DAFTAR[$kunciSalah]['grup'] ?? ''] ?? 'umum');
    }
    $tabAktif = $tabAktif ?: 'umum';
    $tgl = fn ($t) => $t ? $t->format('d/m/Y') : '-';
@endphp
@include('simpanan._gaya')
<style>
    .tab-konfig .nav-link { color: #555; font-weight: 600; font-size: 14px; }
    .tab-konfig .nav-link.active { color: var(--ungu); }
    .tab-konfig { overflow-x: auto; flex-wrap: nowrap; white-space: nowrap; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif
@if ($errors->any())
    <div class="alert alert-danger py-2">
        <strong>Perubahan belum disimpan.</strong> Periksa isian berikut:
        <ul class="mb-0">@foreach ($errors->all() as $pesan) <li>{{ $pesan }}</li> @endforeach</ul>
    </div>
@endif

{{-- Formulir utama dikosongkan: kolom isian di tab memakai atribut form="formUtama" --}}
<form method="POST" action="{{ route('admin.konfigurasi.update') }}" id="formUtama">@csrf @method('PUT')</form>

<ul class="nav nav-tabs tab-konfig mb-3" role="tablist">
    @foreach ($tabGrup as $id => [$judul, $ikon])
        <li class="nav-item"><button type="button" class="nav-link {{ $id === $tabAktif ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-{{ $id }}"><i class="bi {{ $ikon }}"></i> {{ $judul }}</button></li>
    @endforeach
</ul>

<div class="tab-content">
    {{-- ===== Tab berisi isian dari DAFTAR ===== --}}
    @foreach ($tabGrup as $id => [$judul, $ikon, $daftarGrup])
        @continue(! $daftarGrup)
        <div class="tab-pane {{ $id === $tabAktif ? 'show active' : '' }}" id="tab-{{ $id }}">
            <div class="row g-3">
                @foreach ($daftarGrup as $namaGrup)
                    @continue(empty($grup[$namaGrup]))
                    <div class="col-lg-6">
                        <div class="panel-aksi h-100">
                            <div class="judul">{{ $namaGrup === 'SHU' ? 'Persentase SHU' : $namaGrup }}</div>
                            @foreach ($grup[$namaGrup] as $kunci => $d)
                                <div class="mb-3">
                                    <label class="form-label fw-semibold" for="{{ $kunci }}">{{ $d['label'] }}</label>
                                    <div class="input-group">
                                        @if ($d['tipe'] === 'rupiah') <span class="input-group-text">Rp</span> @endif
                                        <input type="text" id="{{ $kunci }}" name="{{ $kunci }}" form="formUtama"
                                               value="{{ old($kunci, $d['tampil']) }}" data-awal="{{ $d['tampil'] }}" data-label="{{ $d['label'] }}"
                                               class="form-control kolom-konfig @error($kunci) is-invalid @enderror {{ $d['tipe'] === 'rupiah' ? 'input-rupiah' : '' }}"
                                               @if ($d['tipe'] === 'persen') inputmode="decimal" @elseif ($d['tipe'] !== 'teks') inputmode="numeric" @endif
                                               autocomplete="off" {{ empty($d['opsional']) ? 'required' : '' }}>
                                        @if ($d['tipe'] === 'persen') <span class="input-group-text">%</span>
                                        @elseif ($d['tipe'] === 'bulan') <span class="input-group-text">bulan</span> @endif
                                    </div>
                                    @if (! empty($d['bantuan'])) <div class="form-text">{{ $d['bantuan'] }}</div> @endif
                                </div>
                            @endforeach

                            @if ($namaGrup === 'Modal Koperasi')
                                <div class="mb-0" id="kotakAlasan" @if (! $adaTransaksi) style="display:none" @endif>
                                    <label class="form-label fw-semibold" for="alasan">Alasan mengubah modal awal</label>
                                    <input type="text" id="alasan" name="alasan" form="formUtama" maxlength="255" value="{{ old('alasan') }}"
                                           class="form-control @error('alasan') is-invalid @enderror" placeholder="Wajib diisi kalau modal awal diubah" autocomplete="off">
                                    <div class="form-text">Sudah ada transaksi, jadi perubahan modal awal ikut menggeser Neraca bulan-bulan lalu. Alasannya dicatat di Riwayat Perubahan.</div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach

                @if ($id === 'shu')
                    {{-- Periode SHU --}}
                    <div class="col-12">
                        <div class="panel-aksi">
                            <div class="judul">Periode SHU</div>
                            <p class="small text-muted">Periode berjalan dari RAT sebelumnya sampai RAT berikutnya. Penutupan (Tutup Buku) dilakukan di menu <a href="{{ route('admin.shu.index') }}">Hitung SHU</a>.</p>
                            <div class="table-responsive mb-3">
                                <table class="table tabel-dash mb-0">
                                    <thead><tr><th>Periode</th><th>Mulai</th><th>Selesai</th><th>Status</th><th>Rumus (wajib / jasa / SHR)</th><th>Ditutup oleh</th></tr></thead>
                                    <tbody>
                                        @foreach ($periode as $p)
                                            <tr>
                                                <td>{{ $p->nama }}</td><td>{{ $tgl($p->mulai) }}</td><td>{{ $p->ditutup() ? $tgl($p->selesai) : 'sekarang' }}</td>
                                                <td><span class="pill {{ $p->ditutup() ? 'pill-abu' : 'pill-biru' }}">{{ $p->ditutup() ? 'Ditutup' : 'Berjalan' }}</span></td>
                                                <td>{{ $p->ditutup() ? $p->persen_wajib + 0 . '% / ' . ($p->persen_jasa + 0) . '% / ' . ($p->persen_shr + 0) . '%' : 'mengikuti pengaturan di atas' }}</td>
                                                <td class="small">{{ $p->ditutup() ? $p->ditutup_oleh_nama . ', ' . $tgl($p->ditutup_pada) : '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <form method="POST" action="{{ route('admin.konfigurasi.periode.ubah') }}" class="d-flex flex-wrap align-items-end gap-2">
                                @csrf @method('PUT')
                                <div>
                                    <label class="form-label fw-semibold mb-1" for="mulaiPeriode">Awal periode yang sedang berjalan</label>
                                    <input type="month" id="mulaiPeriode" name="mulai" class="form-control" value="{{ $berjalan->mulai->format('Y-m') }}"
                                           @if ($mulaiTerendah) min="{{ $mulaiTerendah->format('Y-m') }}" @endif max="{{ now()->format('Y-m') }}" required>
                                </div>
                                <button class="btn btn-outline-dark" onclick="return confirm('Ubah awal periode SHU yang berjalan? Hitungan SHU sementara ikut berubah.');">Simpan Awal Periode</button>
                            </form>
                            <div class="form-text mt-1">Bulan RAT masuk periode lama (bawaan), bisa dipilih lain saat Tutup Buku.</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endforeach

    {{-- ===== Kategori biaya dan pemasukan ===== --}}
    <div class="tab-pane {{ $tabAktif === 'kategori' ? 'show active' : '' }}" id="tab-kategori">
        <div class="row g-3">
            @foreach (['keluar' => 'Biaya Operasional (uang keluar)', 'masuk' => 'Pemasukan Lain (uang masuk)'] as $arah => $judulK)
                <div class="col-lg-6">
                    <div class="panel-aksi h-100">
                        <div class="judul">{{ $judulK }}</div>
                        @foreach ($kategori->where('arah', $arah) as $k)
                            <div class="d-flex align-items-center gap-2 mb-2 {{ $k->aktif ? '' : 'opacity-50' }}">
                                <form method="POST" action="{{ route('admin.konfigurasi.kategori.ubah', $k) }}" class="d-flex gap-2 flex-grow-1">
                                    @csrf @method('PUT')
                                    <input type="text" name="nama" value="{{ $k->nama }}" maxlength="60" class="form-control form-control-sm" aria-label="Nama kategori" required>
                                    <button class="btn btn-sm btn-outline-dark" title="Simpan nama">Simpan</button>
                                </form>
                                <form method="POST" action="{{ route('admin.konfigurasi.kategori.aktif', $k) }}">
                                    @csrf
                                    <button class="btn btn-sm {{ $k->aktif ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $k->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                            </div>
                            @if (($pakai[$k->id] ?? 0) > 0) <div class="small text-muted mb-2" style="margin-top:-4px">Dipakai {{ $pakai[$k->id] }} catatan</div> @endif
                        @endforeach
                        <form method="POST" action="{{ route('admin.konfigurasi.kategori.simpan') }}" class="d-flex gap-2 mt-3">
                            @csrf
                            <input type="hidden" name="arah" value="{{ $arah }}">
                            <input type="text" name="nama" maxlength="60" class="form-control form-control-sm" placeholder="Kategori baru..." aria-label="Kategori baru" required>
                            <button class="tb tb-ungu py-1"><i class="bi bi-plus-lg"></i> Tambah</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="small text-muted mt-2">Kategori tidak dihapus, hanya dinonaktifkan: tidak muncul lagi di pilihan, tetapi catatan lama tetap utuh. Mengubah nama tidak mengubah catatan lama.</p>
    </div>

    {{-- ===== Riwayat perubahan ===== --}}
    <div class="tab-pane {{ $tabAktif === 'riwayat' ? 'show active' : '' }}" id="tab-riwayat">
        <div class="panel-dash" style="height:auto">
            <div class="judul"><span>Riwayat Perubahan (30 terakhir)</span></div>
            <div class="table-responsive">
                <table class="table tabel-dash table-hover mb-0">
                    <thead><tr><th>Waktu</th><th>Yang diubah</th><th>Sebelum</th><th>Sesudah</th><th>Alasan</th><th>Oleh</th></tr></thead>
                    <tbody>
                        @forelse ($riwayat as $r)
                            <tr>
                                <td class="text-nowrap">{{ $r->created_at?->format('d/m/Y H:i') }}</td><td>{{ $r->label }}</td>
                                <td>{{ $r->nilai_lama ?? '-' }}</td><td>{{ $r->nilai_baru ?? '-' }}</td><td class="small">{{ $r->alasan ?: '-' }}</td><td class="small">{{ $r->diubah_oleh_nama }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-3">Belum ada perubahan yang tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ===== Simpan ===== --}}
<div class="d-flex flex-wrap align-items-center gap-3 mt-3" id="barisSimpan">
    <button type="button" class="tb tb-ungu" id="btnSimpan"><i class="bi bi-check2-circle"></i> Simpan Perubahan</button>
    <small class="text-muted">
        Berlaku untuk tab Umum, Simpanan, Pinjaman, Keuangan, dan SHU.
        @if ($terakhirTeks) Terakhir diubah: {{ $terakhirTeks }}. @else Belum pernah diubah, saat ini memakai angka bawaan. @endif
    </small>
</div>
<p class="text-muted small mt-2 mb-0">Batas lama cicilan Pinjaman Bulanan (menurut nominal) belum bisa diatur di sini.</p>

<div class="modal fade" id="modalSimpanKonfig" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Periksa dulu</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body"><div id="daftarUbah" class="small"></div><p class="small text-muted mt-3 mb-0">Angka baru langsung dipakai untuk transaksi berikutnya dan dicatat di Riwayat Perubahan.</p></div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Periksa lagi</button><button type="button" class="tb tb-ungu" id="btnYa">Ya, simpan</button></div>
        </div>
    </div>
</div>

<script>
    // Titik pemisah ribuan saat mengetik
    document.querySelectorAll('.input-rupiah').forEach(function (el) {
        el.addEventListener('input', function () { var a = el.value.replace(/\D/g, ''); el.value = a ? Number(a).toLocaleString('id-ID') : ''; });
    });

    // Tombol Simpan: tampilkan daftar nilai lama -> baru dulu
    document.getElementById('btnSimpan').addEventListener('click', function () {
        var daftar = document.getElementById('daftarUbah'), ada = false;
        daftar.innerHTML = '';
        document.querySelectorAll('.kolom-konfig').forEach(function (el) {
            if (el.value.trim() === el.dataset.awal.trim()) return;
            ada = true;
            var r = document.createElement('div'); r.className = 'py-1 border-bottom';
            var l = document.createElement('div'); l.className = 'fw-semibold'; l.textContent = el.dataset.label;
            var v = document.createElement('div'); v.className = 'text-muted'; v.textContent = (el.dataset.awal || '(kosong)') + '  →  ' + (el.value || '(kosong)');
            r.appendChild(l); r.appendChild(v); daftar.appendChild(r);
        });
        if (!ada) { daftar.textContent = 'Tidak ada yang berubah.'; }
        document.getElementById('btnYa').style.display = ada ? '' : 'none';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSimpanKonfig')).show();
    });
    document.getElementById('btnYa').addEventListener('click', function () { this.disabled = true; document.getElementById('formUtama').submit(); });

    // Tombol Simpan hanya relevan di tab berisi isian
    var barisSimpan = document.getElementById('barisSimpan');
    function atur(id) { barisSimpan.style.display = (id === 'tab-kategori' || id === 'tab-riwayat') ? 'none' : ''; }
    document.querySelectorAll('[data-bs-toggle=tab]').forEach(function (t) { t.addEventListener('shown.bs.tab', function () { atur(t.dataset.bsTarget.slice(1)); }); });
    atur('tab-{{ $tabAktif }}');
</script>
@endsection
