@extends('layouts.app')

@section('title', 'Pengingat WhatsApp')
@section('subtitle', 'Kirim pengingat tagihan, slip SHU, dan ringkasan ke WhatsApp anggota')

@section('content')
@include('simpanan._gaya')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $jenisSemua = \App\Support\Pengingat::JENIS;
    $tabAktif = in_array(request('tab'), ['template', 'riwayat'], true) ? request('tab') : 'kirim';

    // Kolom tabel per jenis pesan: [judul kolom, kunci data, tebal?]
    $kolom = match ($jenis) {
        'shu'       => [['Wajib', 'wajib'], ['Jasa', 'jasa'], ['SHR', 'shr'], ['SHU', 'shu', true]],
        'ringkasan' => [['Simpanan', 'simpanan'], ['Sisa Pinjaman', 'sisa', true]],
        default     => [['Cicilan', 'cicilan'], ['Denda', 'denda'], ['Wajib', 'wajib'], ['Total', 'total', true]],
    };
    $bawa = array_filter(['jenis' => $jenis, 'periode' => $jenis === 'shu' ? ($periode->id ?? null) : null]);
@endphp
<style>
    .kartu-wa { background: #fff; border: 1px solid var(--garis); border-radius: 14px; padding: 12px 16px; height: 100%; }
    .kartu-wa .label { font-size: 13px; color: #666; }
    .kartu-wa .angka { font-size: 22px; font-weight: 700; }
    .tabel-wa td, .tabel-wa th { font-size: 14px; }
    .tombol-wa { background: #25d366; color: #fff; border: 0; border-radius: 8px; padding: 5px 11px; font-weight: 600; font-size: 13px; white-space: nowrap; }
    .tombol-wa:hover { background: #1fb457; color: #fff; }
    .tombol-wa:disabled { opacity: .5; }
    .pratinjau-wa { white-space: pre-wrap; background: #e7f6ec; border: 1px solid #cfe8d6; border-radius: 10px; padding: 10px 12px; font-size: 13px; min-height: 120px; }
    .panel-kanan { position: sticky; top: 12px; }
    .baris-pilih { cursor: pointer; }
    .baris-pilih.terpilih { background: #f3eefa !important; }
    .kartu-template { border: 1px solid var(--garis); border-radius: 12px; padding: 12px 14px; background: #fff; height: 100%; }
    .kartu-template .isi { white-space: pre-wrap; font-size: 13px; color: #555; max-height: 130px; overflow: hidden; }
</style>

@if (session('sukses')) <div class="alert alert-success">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

{{-- Jenis pesan --}}
<ul class="nav nav-pills mb-3">
    @foreach ($jenisSemua as $kode => $nama)
        <li class="nav-item">
            <a class="nav-link {{ $kode === $jenis ? 'active' : '' }}" href="{{ route('admin.pengingat.index', ['jenis' => $kode, 'tab' => $tabAktif]) }}">{{ $nama }}</a>
        </li>
    @endforeach
</ul>

<ul class="nav nav-tabs tab-simpanan mb-3">
    <li class="nav-item"><button class="nav-link {{ $tabAktif === 'kirim' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#p-kirim" type="button">Kirim</button></li>
    <li class="nav-item"><button class="nav-link {{ $tabAktif === 'template' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#p-template" type="button">Template</button></li>
    <li class="nav-item"><button class="nav-link {{ $tabAktif === 'riwayat' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#p-riwayat" type="button">Riwayat</button></li>
</ul>

<div class="tab-content">
{{-- ================= KIRIM ================= --}}
<div class="tab-pane fade {{ $tabAktif === 'kirim' ? 'show active' : '' }}" id="p-kirim">
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="kartu-wa"><div class="label">Anggota di daftar</div><div class="angka">{{ $ringkas['jumlah'] }}</div></div></div>
        <div class="col-6 col-lg-3"><div class="kartu-wa"><div class="label">Belum dikirim bulan ini</div><div class="angka">{{ $ringkas['belum'] }}</div></div></div>
        <div class="col-6 col-lg-3"><div class="kartu-wa"><div class="label">{{ $jenis === 'pengingat' ? 'Sudah terlambat' : 'Terlambat (tagihan saja)' }}</div><div class="angka" style="color:#c0392b">{{ $ringkas['terlambat'] }}</div></div></div>
        <div class="col-6 col-lg-3"><div class="kartu-wa"><div class="label">No. HP tidak valid</div><div class="angka" style="color:{{ $ringkas['tidak_valid'] ? '#c0392b' : 'inherit' }}">{{ $ringkas['tidak_valid'] }}</div></div></div>
    </div>

    @if ($jenis === 'shu')
        @if ($daftarPeriode->isEmpty())
            <div class="alert alert-warning">Belum ada periode SHU yang ditutup, jadi belum ada slip yang bisa dikirim. Tutup Buku dulu di menu <a href="{{ route('admin.shu.index') }}">Hitung SHU</a>.</div>
        @else
            <form method="GET" action="{{ route('admin.pengingat.index') }}" class="d-flex align-items-end gap-2 mb-3">
                <input type="hidden" name="jenis" value="shu">
                <div>
                    <label class="form-label fw-semibold mb-1" for="periode">Periode SHU</label>
                    <select name="periode" id="periode" class="form-select" onchange="this.form.submit()">
                        @foreach ($daftarPeriode as $ps)
                            <option value="{{ $ps->id }}" @selected($periode && $ps->id === $periode->id)>{{ $ps->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        @endif
    @endif

    <div class="alert alert-info py-2">
        <i class="bi bi-info-circle"></i>
        Sistem tidak mengirim pesan sendiri. Tombol <strong>WhatsApp</strong> membuka WhatsApp dengan nomor dan pesan yang sudah terisi.
        Pesan baru terkirim setelah Anda menekan kirim di WhatsApp.
    </div>

    @if (! $dipakai)
        <div class="alert alert-warning">Belum ada template untuk jenis pesan ini. Buat dulu di tab <strong>Template</strong>.</div>
    @endif

    <div class="row g-3">
        {{-- Daftar --}}
        <div class="col-lg-8">
            <div class="panel-dash" style="height:auto">
                <div class="judul flex-wrap gap-2">
                    <span>Daftar Anggota <span class="text-muted small" id="info-jumlah"></span></span>
                    <div class="d-flex gap-2">
                        <select id="saring" class="form-select form-select-sm" style="width:auto" aria-label="Saring">
                            <option value="">Semua</option>
                            <option value="terlambat">Terlambat</option>
                            <option value="belum">Belum dikirim bulan ini</option>
                            <option value="tidakvalid">No. HP tidak valid</option>
                        </select>
                        <input type="search" id="cari" class="form-control form-control-sm" style="width:200px" placeholder="Cari nama atau No. HP..." autocomplete="off">
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 tabel-wa">
                        <thead class="table-light">
                            <tr>
                                <th style="width:34px"><input type="checkbox" id="pilih-semua" class="form-check-input" title="Pilih semua yang tampil"></th>
                                <th>Nama</th>
                                @foreach ($kolom as $k) <th class="text-end d-none d-xl-table-cell">{{ $k[0] }}</th> @endforeach
                                <th>Terakhir</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="isi-daftar">
                            @foreach ($daftar as $d)
                                <tr class="baris-pilih" data-id="{{ $d['user_id'] }}"
                                    data-cari="{{ mb_strtolower($d['nama'] . ' ' . $d['no_hp']) }}"
                                    data-terlambat="{{ ! empty($d['terlambat']) ? 1 : 0 }}"
                                    data-belum="{{ $d['bulan_ini'] ? 0 : 1 }}"
                                    data-valid="{{ $d['nomor_wa'] ? 1 : 0 }}"
                                    data-nama="{{ $d['nama'] }}"
                                    data-pesan="{{ $d['pesan'] }}">
                                    <td><input type="checkbox" class="form-check-input pilih" @disabled(! $d['nomor_wa'] || ! $dipakai)></td>
                                    <td>
                                        {{ $d['nama'] }}
                                        @if (! empty($d['terlambat'])) <span class="badge text-bg-danger">Terlambat</span> @endif
                                        <div class="text-muted small">{{ $d['no_hp'] ?: '-' }}</div>
                                    </td>
                                    @foreach ($kolom as $k)
                                        <td class="text-end d-none d-xl-table-cell {{ ! empty($k[2]) ? 'fw-bold' : '' }}">{{ $rp($d[$k[1]]) }}</td>
                                    @endforeach
                                    <td class="small kolom-terakhir">
                                        @if ($d['terakhir']) {{ $d['terakhir'] }} @else <span class="text-muted">Belum pernah</span> @endif
                                    </td>
                                    <td class="text-end">
                                        @if (! $d['nomor_wa'])
                                            <a href="{{ route('admin.anggota.edit', $d['user_id']) }}" class="btn btn-sm btn-outline-danger" title="Perbaiki nomor HP">No. HP tidak valid</a>
                                        @elseif ($dipakai)
                                            <button type="button" class="tombol-wa kirim-satu"><i class="bi bi-whatsapp"></i> Kirim</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            <tr id="kosong" style="display:none"><td colspan="{{ count($kolom) + 4 }}" class="text-center text-muted py-4">Tidak ada anggota yang cocok.</td></tr>
                        </tbody>
                    </table>
                </div>
                @if (empty($daftar))
                    <div class="text-center text-muted py-4">
                        @if ($jenis === 'pengingat') Tidak ada anggota yang perlu diingatkan untuk {{ $bulanTeks }}.
                        @elseif ($jenis === 'shu') Belum ada hasil SHU untuk dikirim.
                        @else Belum ada data simpanan atau pinjaman anggota. @endif
                    </div>
                @endif
            </div>
            <div class="form-text mt-2">
                @if ($jenis === 'pengingat')
                    Masuk daftar: anggota aktif dengan cicilan yang jatuh tempo sampai akhir bulan ini atau sudah terlambat (beserta denda), dan yang Simpanan Wajib bulan ini dicatat "belum".
                @elseif ($jenis === 'shu')
                    Slip diambil dari hasil periode yang sudah ditutup, jadi angkanya sama dengan hasil resmi.
                @else
                    Saldo dan sisa pinjaman dihitung per hari ini untuk semua anggota aktif yang punya simpanan atau pinjaman.
                @endif
            </div>
        </div>

        {{-- Panel kanan: template, antrian, pratinjau --}}
        <div class="col-lg-4">
            <div class="panel-kanan">
                <div class="panel-aksi mb-3">
                    <label class="form-label fw-semibold mb-1" for="pilih-template">Template yang dipakai</label>
                    <select id="pilih-template" class="form-select form-select-sm mb-3" @disabled(! $dipakai)>
                        @foreach ($templates as $t)
                            <option value="{{ $t->id }}" @selected($dipakai && $t->id === $dipakai->id)>{{ $t->nama }}</option>
                        @endforeach
                    </select>

                    <div class="fw-semibold mb-1">Antrian kirim</div>
                    <div id="antrian-kosong" class="small text-muted mb-2">Centang beberapa anggota di daftar, lalu mulai. Pesan dikirim satu per satu.</div>
                    <div id="antrian-aktif" style="display:none">
                        <div class="small mb-1">Giliran <strong id="antri-ke"></strong> dari <strong id="antri-total"></strong>: <strong id="antri-nama"></strong></div>
                        <div class="d-flex gap-2">
                            <button type="button" class="tombol-wa" id="antri-kirim"><i class="bi bi-whatsapp"></i> Buka WhatsApp</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="antri-lewati">Lewati</button>
                            <button type="button" class="btn btn-sm btn-outline-dark" id="antri-henti">Selesai</button>
                        </div>
                        <div class="form-text">Setelah menekan kirim di WhatsApp, kembali ke sini dan tekan Buka WhatsApp lagi untuk anggota berikutnya.</div>
                    </div>
                    <button type="button" class="tb tb-ungu w-100 justify-content-center" id="antri-mulai" disabled><i class="bi bi-play-fill"></i> Mulai kirim (<span id="jml-pilih">0</span> dipilih)</button>
                    <div id="antri-pesan" class="small mt-2"></div>
                </div>

                <div class="panel-aksi">
                    <div class="fw-semibold mb-1">Pratinjau pesan</div>
                    <div class="small text-muted mb-2" id="pratinjau-untuk">Klik salah satu baris untuk melihat pesannya.</div>
                    <div class="pratinjau-wa" id="pratinjau">@if ($daftar && $dipakai){{ $daftar[0]['pesan'] }}@endif</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ================= TEMPLATE ================= --}}
<div class="tab-pane fade {{ $tabAktif === 'template' ? 'show active' : '' }}" id="p-template">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="fw-semibold">Template pesan: {{ $jenisSemua[$jenis] }}</div>
        <a href="{{ route('admin.pengingat.template.baru', ['jenis' => $jenis]) }}" class="tb tb-ungu"><i class="bi bi-plus-lg"></i> Template Baru</a>
    </div>
    <div class="form-text mb-3">Tanda seperti <code>{nama}</code> dan <code>{rincian}</code> otomatis diganti data tiap anggota. Daftar tandanya ada di halaman edit.</div>
    <div class="row g-3">
        @foreach ($templates as $t)
            <div class="col-md-6 col-xl-4">
                <div class="kartu-template">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <strong>{{ $t->nama }}</strong>
                        @if ($dipakai && $t->id === $dipakai->id) <span class="badge text-bg-success">Dipakai</span> @endif
                    </div>
                    <div class="isi my-2">{{ $t->isi }}</div>
                    <div class="text-muted small mb-2">
                        Dibuat oleh {{ $t->dibuat_oleh_nama }}@if ($t->diubah_oleh_nama), terakhir diubah oleh {{ $t->diubah_oleh_nama }}@endif
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('admin.pengingat.index', ['jenis' => $jenis, 'template' => $t->id]) }}" class="btn btn-sm btn-outline-success">Pakai</a>
                        <a href="{{ route('admin.pengingat.template.edit', $t) }}" class="btn btn-sm btn-outline-dark">Edit</a>
                        @if (isset($bawaan[$t->jenis][$t->nama]) && $bawaan[$t->jenis][$t->nama] !== $t->isi)
                            <form method="POST" action="{{ route('admin.pengingat.template.bawaan', $t) }}" onsubmit="return confirm('Kembalikan isi template &quot;{{ addslashes($t->nama) }}&quot; ke bawaan sistem? Isi yang sekarang akan hilang.');">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary">Kembalikan ke bawaan</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.pengingat.template.hapus', $t) }}" onsubmit="return confirm('Hapus template &quot;{{ addslashes($t->nama) }}&quot;?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- ================= RIWAYAT ================= --}}
<div class="tab-pane fade {{ $tabAktif === 'riwayat' ? 'show active' : '' }}" id="p-riwayat">
    <div class="panel-dash mb-3" style="height:auto">
        <div class="judul"><span>Riwayat Pengiriman (100 terakhir, semua jenis)</span></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 tabel-wa">
                <thead class="table-light">
                    <tr><th>Waktu</th><th>Anggota</th><th>Jenis</th><th>Template</th><th>Dibuka oleh</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($riwayat as $r)
                        <tr>
                            <td>{{ $r->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $r->nama_anggota }}</td>
                            <td>{{ $jenisSemua[$r->jenis] ?? $r->jenis }}</td>
                            <td>{{ $r->template_nama }}</td>
                            <td>{{ $r->dikirim_oleh_nama }}</td>
                            <td><details><summary class="small text-muted" style="cursor:pointer">Pesan</summary><div class="pratinjau-wa mt-1" style="max-width:380px">{{ $r->pesan }}</div></details></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">Belum ada pengiriman.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="form-text px-3 pb-3">Tercatat saat tombol Kirim ditekan. Sistem tidak bisa memastikan pesannya benar-benar terkirim di WhatsApp.</div>
    </div>
</div>
</div>

<script>
(function () {
    var URL_KIRIM = @json(route('admin.pengingat.kirim'));
    var TOKEN = @json(csrf_token());
    var JENIS = @json($jenis);
    var PERIODE = @json($periode->id ?? null);
    var TEMPLATE = @json($dipakai->id ?? null);

    var baris = Array.prototype.slice.call(document.querySelectorAll('#isi-daftar tr[data-id]'));
    var cari = document.getElementById('cari'), saring = document.getElementById('saring');
    var semua = document.getElementById('pilih-semua');
    var btnMulai = document.getElementById('antri-mulai'), jmlPilih = document.getElementById('jml-pilih');
    var pesanAntri = document.getElementById('antri-pesan');
    if (!baris.length) return;

    // ---- Saring dan cari ----
    function terapkan() {
        var q = cari.value.trim().toLowerCase(), f = saring.value, n = 0;
        baris.forEach(function (tr) {
            var ok = (q === '' || tr.dataset.cari.indexOf(q) !== -1)
                && (f === '' || (f === 'terlambat' && tr.dataset.terlambat === '1') || (f === 'belum' && tr.dataset.belum === '1' && tr.dataset.valid === '1') || (f === 'tidakvalid' && tr.dataset.valid === '0'));
            tr.style.display = ok ? '' : 'none';
            if (ok) n++;
        });
        document.getElementById('kosong').style.display = n === 0 ? '' : 'none';
        document.getElementById('info-jumlah').textContent = '(' + n + ' tampil)';
        hitungPilih();
    }
    cari.addEventListener('input', terapkan);
    saring.addEventListener('change', terapkan);

    // ---- Pilih ----
    function terpilih() {
        return baris.filter(function (tr) { var c = tr.querySelector('.pilih'); return c && c.checked && !c.disabled && tr.style.display !== 'none'; });
    }
    function hitungPilih() {
        var n = terpilih().length;
        jmlPilih.textContent = n;
        btnMulai.disabled = n === 0 || antrian !== null;
        baris.forEach(function (tr) { var c = tr.querySelector('.pilih'); tr.classList.toggle('terpilih', !!(c && c.checked)); });
    }
    semua.addEventListener('change', function () {
        baris.forEach(function (tr) {
            var c = tr.querySelector('.pilih');
            if (c && !c.disabled && tr.style.display !== 'none') c.checked = semua.checked;
        });
        hitungPilih();
    });
    baris.forEach(function (tr) {
        var c = tr.querySelector('.pilih');
        if (c) c.addEventListener('change', hitungPilih);
        tr.addEventListener('click', function (e) {
            if (e.target.closest('button, a, input')) return;
            tampilPesan(tr);
        });
    });

    // ---- Pratinjau ----
    function tampilPesan(tr) {
        document.getElementById('pratinjau').textContent = tr.dataset.pesan;
        document.getElementById('pratinjau-untuk').textContent = 'Untuk: ' + tr.dataset.nama;
    }
    tampilPesan(baris[0]);

    // ---- Ganti template ----
    var pt = document.getElementById('pilih-template');
    pt.addEventListener('change', function () {
        var u = new URL(location.href);
        u.searchParams.set('template', pt.value);
        u.searchParams.set('tab', 'kirim');
        location.href = u.toString();
    });

    // ---- Kirim: catat di server lalu buka WhatsApp ----
    // Jendela dibuka dulu (saat diklik) supaya tidak diblokir browser, alamatnya diisi setelah dicatat.
    function kirim(tr, selesai) {
        var jendela = window.open('', '_blank');
        var data = new FormData();
        data.append('_token', TOKEN);
        data.append('user_id', tr.dataset.id);
        data.append('template_id', TEMPLATE);
        data.append('jenis', JENIS);
        if (PERIODE) data.append('periode', PERIODE);
        fetch(URL_KIRIM, { method: 'POST', body: data, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok && j.ok, j: j }; }); })
            .then(function (h) {
                if (!h.ok) { if (jendela) jendela.close(); alert(h.j.pesan || 'Gagal mencatat pengiriman.'); selesai(false); return; }
                if (jendela) jendela.location = h.j.url; else location.href = h.j.url;
                var sel = tr.querySelector('.kolom-terakhir');
                if (sel) sel.innerHTML = '<span class="text-success">Baru saja dibuka</span>';
                tr.dataset.belum = '0';
                selesai(true);
            })
            .catch(function () { if (jendela) jendela.close(); alert('Tidak bisa menghubungi server. Coba lagi.'); selesai(false); });
    }
    document.querySelectorAll('.kirim-satu').forEach(function (b) {
        b.addEventListener('click', function () {
            b.disabled = true;
            kirim(b.closest('tr'), function () { b.disabled = false; });
        });
    });

    // ---- Antrian ----
    var antrian = null, posisi = 0;
    function tampilAntrian() {
        var aktif = antrian !== null;
        document.getElementById('antrian-aktif').style.display = aktif ? '' : 'none';
        document.getElementById('antrian-kosong').style.display = aktif ? 'none' : '';
        btnMulai.style.display = aktif ? 'none' : '';
        if (aktif) {
            document.getElementById('antri-ke').textContent = posisi + 1;
            document.getElementById('antri-total').textContent = antrian.length;
            document.getElementById('antri-nama').textContent = antrian[posisi].dataset.nama;
            tampilPesan(antrian[posisi]);
        }
        hitungPilih();
    }
    function lanjut(kirimBerhasil) {
        var tr = antrian[posisi];
        var c = tr.querySelector('.pilih'); if (c) c.checked = false;
        posisi++;
        if (posisi >= antrian.length) {
            pesanAntri.textContent = 'Antrian selesai.';
            antrian = null;
        }
        tampilAntrian();
    }
    btnMulai.addEventListener('click', function () {
        antrian = terpilih(); posisi = 0; pesanAntri.textContent = '';
        if (antrian.length) tampilAntrian(); else antrian = null;
    });
    document.getElementById('antri-kirim').addEventListener('click', function () {
        var tombol = this; tombol.disabled = true;
        kirim(antrian[posisi], function (ok) { tombol.disabled = false; if (ok) lanjut(true); });
    });
    document.getElementById('antri-lewati').addEventListener('click', function () { lanjut(false); });
    document.getElementById('antri-henti').addEventListener('click', function () { antrian = null; pesanAntri.textContent = 'Antrian dihentikan.'; tampilAntrian(); });

    terapkan();
})();
</script>
@endsection
