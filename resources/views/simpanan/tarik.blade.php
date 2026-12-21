@extends('layouts.app')

@section('title', 'Tarik Simpanan')
@section('subtitle', 'Proses penarikan simpanan anggota')

@section('content')
@php
    $warna = ['pokok' => 'var(--nila)', 'wajib' => 'var(--hijau)', 'shr' => 'var(--oranye)', 'sukarela' => 'var(--biru)'];
    $nama = ['pokok' => 'Pokok', 'wajib' => 'Wajib', 'shr' => 'SHR', 'sukarela' => 'Lainnya'];
@endphp
@include('simpanan._gaya')

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif
@if ($errors->any())
    <div class="alert alert-danger py-2">
        <ul class="mb-0">
            @foreach ($errors->all() as $pesan) <li>{{ $pesan }}</li> @endforeach
        </ul>
    </div>
@endif

<div class="row g-3 baris-tinggi">
    <div class="col-lg-6 kolom-form">
        <div class="panel-dash">
            <div class="judul"><span>Form Penarikan Simpanan</span></div>

            <form method="POST" action="{{ route('admin.penarikan.store') }}" class="px-3 pb-3" id="formTarik">
                @csrf
                <input type="hidden" name="nominal" id="nominal" value="{{ old('nominal') }}">

                <div class="mb-3">
                    <label class="form-label fw-bold small">Cari Anggota</label>
                    @include('simpanan._pilih-anggota')
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Jenis Simpanan yang Ditarik <span class="fw-normal text-muted" id="petunjukJenis">(pilih anggota dulu)</span></label>
                    <div class="row g-2">
                        @foreach ($nama as $k => $n)
                            <div class="col-6 col-md-3 pilih-jenis">
                                <input type="radio" name="jenis" id="jenis_{{ $k }}" value="{{ $k }}" @checked(old('jenis') === $k) disabled>
                                <label class="kartu-jenis" for="jenis_{{ $k }}" style="--c: {{ $warna[$k] }}">
                                    <div class="nm">{{ $n }}</div>
                                    <div class="nilai" data-saldo="{{ $k }}">-</div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <div id="peringatan" class="alert alert-warning py-2 small mt-2 mb-0" style="display:none"></div>
                </div>

                <div class="row g-3 mb-2">
                    <div class="col-sm-5">
                        <label class="form-label fw-bold small">Tanggal Penarikan</label>
                        <input type="date" name="tanggal" id="tanggal" class="form-control"
                               value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-sm-7">
                        <label class="form-label fw-bold small">Jumlah Penarikan</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" inputmode="numeric" id="nominalTampil" class="form-control text-end"
                                   autocomplete="off" placeholder="0">
                            <button type="button" id="tarikSemua" class="btn btn-outline-dark">Tarik semua</button>
                        </div>
                    </div>
                </div>

                <div id="sisaSaldo" class="small mb-3" style="display:none"></div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Keterangan / Alasan Penarikan</label>
                    <textarea name="keterangan" id="keterangan" class="form-control" rows="2" maxlength="255"
                              placeholder="Contoh: pensiun, pindah tugas ke sekolah lain...">{{ old('keterangan') }}</textarea>
                </div>

                <div id="galat" class="alert alert-danger py-2 small" style="display:none"></div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="tb tb-ungu"><i class="bi bi-cash-coin"></i> Proses Penarikan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6 d-flex">
        <div class="panel-dash panel-tabel w-100">
            <div class="judul">
                <span>Penarikan Terbaru</span>
                <span class="small text-muted fw-normal" id="jumlahRiwayat">{{ $terbaru->count() }} data</span>
            </div>
            <div class="px-3 pb-2">
                <input type="search" id="cariRiwayat" class="form-control form-control-sm" placeholder="Cari nama atau jenis...">
            </div>
            <div class="gulung-tabel">
                <table class="table tabel-dash mb-0">
                    <thead><tr><th>Tanggal</th><th>Nama</th><th>Jenis</th><th class="text-end">Nominal</th></tr></thead>
                    <tbody id="isiRiwayat">
                        @forelse ($terbaru as $t)
                            <tr data-cari="{{ mb_strtolower($t->nama_anggota . ' ' . config('koperasi.jenis_singkat')[$t->jenis]) }}">
                                <td class="text-nowrap">{{ $t->tanggal->format('d/m/Y') }}</td>
                                <td><a href="{{ route('admin.simpanan-data.show', $t->user_id) }}" class="text-decoration-none">{{ $t->nama_anggota }}</a></td>
                                <td>{{ config('koperasi.jenis_singkat')[$t->jenis] }}</td>
                                <td class="text-end text-nowrap text-danger fw-semibold">-Rp {{ number_format($t->nominal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada penarikan.</td></tr>
                        @endforelse
                        <tr id="tidakAda" style="display:none"><td colspan="4" class="text-center text-muted py-4">Tidak ada yang cocok.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@include('simpanan._modal-konfirmasi')
@include('simpanan._skrip')
<script>
    var labelJenis = @json(config('koperasi.jenis_simpanan'));
    var JENIS = ['pokok', 'wajib', 'shr', 'sukarela'];
    var form = document.getElementById('formTarik');
    var nominalEl = document.getElementById('nominal');
    var tampilEl = document.getElementById('nominalTampil');
    var galatEl = document.getElementById('galat');
    var peringatanEl = document.getElementById('peringatan');
    var sisaEl = document.getElementById('sisaSaldo');
    var terpilih = null;
    var kotak = pasangNominal(tampilEl, nominalEl, function () { perbaruiSisa(); });
    kotak.atur(parseInt(nominalEl.value, 10) || 0);

    function radio(k) { return document.getElementById('jenis_' + k); }
    function jenisDipilih() {
        for (var i = 0; i < JENIS.length; i++) { if (radio(JENIS[i]).checked) { return JENIS[i]; } }
        return null;
    }

    function perbaruiSisa() {
        var j = jenisDipilih();
        if (!terpilih || !j) { sisaEl.style.display = 'none'; return; }
        var saldo = Math.max(terpilih.saldo[j], 0);
        var nominal = parseInt(nominalEl.value, 10) || 0;
        var sisa = saldo - nominal;
        sisaEl.style.display = 'block';
        if (sisa < 0) {
            sisaEl.className = 'small mb-3 text-danger fw-semibold';
            sisaEl.textContent = 'Melebihi saldo ' + labelJenis[j] + ' (' + rp(saldo) + ').';
        } else {
            sisaEl.className = 'small mb-3 text-muted';
            sisaEl.textContent = 'Sisa saldo ' + labelJenis[j] + ' setelah penarikan: ' + rp(sisa);
        }
    }

    function perbarui() {
        var petunjuk = document.getElementById('petunjukJenis');
        JENIS.forEach(function (k) {
            var r = radio(k);
            var nilai = document.querySelector('[data-saldo="' + k + '"]');
            if (!terpilih) { r.disabled = true; r.checked = false; nilai.textContent = '-'; return; }
            var s = Math.max(terpilih.saldo[k], 0);
            nilai.textContent = rp(s);
            r.disabled = s <= 0;
            if (r.disabled) { r.checked = false; }
        });

        if (!terpilih) {
            petunjuk.textContent = '(pilih anggota dulu)';
            peringatanEl.style.display = 'none';
            sisaEl.style.display = 'none';
            return;
        }
        if (!jenisDipilih()) {
            for (var i = 0; i < JENIS.length; i++) {
                if (!radio(JENIS[i]).disabled) { radio(JENIS[i]).checked = true; break; }
            }
        }
        petunjuk.textContent = jenisDipilih() ? '(klik kartu untuk memilih)' : '(anggota ini tidak punya saldo)';

        var j = jenisDipilih();
        var pesan = '';
        if (!terpilih.aktif) {
            pesan = 'Akun ini nonaktif. Penarikan di sini untuk menyelesaikan saldo anggota yang sudah keluar.';
        } else if (j === 'pokok' || j === 'wajib') {
            pesan = 'Simpanan Pokok dan Wajib umumnya hanya ditarik saat anggota keluar dari koperasi. Pastikan sesuai aturan koperasi.';
        }
        peringatanEl.textContent = pesan;
        peringatanEl.style.display = pesan ? 'block' : 'none';
        perbaruiSisa();
    }

    document.addEventListener('anggota-dipilih', function (e) { terpilih = e.detail; perbarui(); });
    JENIS.forEach(function (k) { radio(k).addEventListener('change', perbarui); });

    document.getElementById('tarikSemua').addEventListener('click', function () {
        var j = jenisDipilih();
        if (!terpilih || !j) { return; }
        var s = terpilih.saldo[j];
        if (s > 0) { kotak.atur(s); }
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        galatEl.style.display = 'none';
        var j = jenisDipilih();
        var nominal = parseInt(nominalEl.value, 10) || 0;
        var ket = document.getElementById('keterangan').value.trim();
        var galat = '';
        if (!terpilih) { galat = 'Pilih anggota terlebih dahulu.'; }
        else if (!j) { galat = 'Pilih jenis simpanan yang ditarik.'; }
        else if (nominal < 1) { galat = 'Jumlah penarikan wajib diisi.'; }
        else if (nominal > Math.max(terpilih.saldo[j], 0)) { galat = 'Jumlah penarikan melebihi saldo.'; }
        else if (!ket) { galat = 'Alasan penarikan wajib diisi.'; }
        if (galat) { galatEl.textContent = galat; galatEl.style.display = 'block'; return; }

        var tgl = document.getElementById('tanggal').value.split('-').reverse().join('/');
        var baris = [
            ['Anggota', terpilih.nama], ['Jenis', labelJenis[j]], ['Tanggal', tgl],
            ['Jumlah ditarik', rp(nominal)],
            ['Sisa saldo ' + labelJenis[j], rp(terpilih.saldo[j] - nominal)],
            ['Alasan', ket]
        ];
        bukaKonfirmasi('Proses penarikan ini?', baris, 'Ya, proses', function () { form.submit(); });
    });

    var cari = document.getElementById('cariRiwayat');
    cari.addEventListener('input', function () {
        var kata = cari.value.trim().toLowerCase();
        var baris = document.querySelectorAll('#isiRiwayat tr[data-cari]');
        var n = 0;
        baris.forEach(function (tr) {
            var cocok = tr.dataset.cari.indexOf(kata) !== -1;
            tr.style.display = cocok ? '' : 'none';
            if (cocok) { n++; }
        });
        document.getElementById('tidakAda').style.display = (baris.length && n === 0) ? '' : 'none';
        document.getElementById('jumlahRiwayat').textContent = n + ' data';
    });
</script>
@endsection