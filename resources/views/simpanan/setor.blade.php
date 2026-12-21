@extends('layouts.app')

@section('title', 'Setor Simpanan')
@section('subtitle', 'Catat Simpanan Pokok dan Simpanan Lainnya (sukarela)')

@section('content')
@php
    $warna = ['pokok' => 'var(--nila)', 'wajib' => 'var(--hijau)', 'shr' => 'var(--oranye)', 'sukarela' => 'var(--biru)'];
    $nama = ['pokok' => 'Pokok', 'wajib' => 'Wajib', 'shr' => 'SHR', 'sukarela' => 'Lainnya'];
    $jenisAwal = old('jenis', 'pokok');
    $nominalAwal = old('nominal', $jenisAwal === 'pokok' ? config('koperasi.nominal.pokok') : '');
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
            <div class="judul"><span>Form Setoran</span></div>

            <form method="POST" action="{{ route('admin.setoran.store') }}" class="px-3 pb-3" id="formSetor">
                @csrf
                <input type="hidden" name="nominal" id="nominal" value="{{ $nominalAwal }}">

                <div class="mb-3">
                    <label class="form-label fw-bold small">Cari Anggota</label>
                    @include('simpanan._pilih-anggota')
                </div>

                <div id="saldoKartu" class="row g-2 mb-3" style="display:none">
                    @foreach ($nama as $k => $n)
                        <div class="col-6 col-md-3">
                            <div class="kartu-jenis info" style="--c: {{ $warna[$k] }}">
                                <div class="nm">{{ $n }}</div>
                                <div class="nilai" data-saldo="{{ $k }}">Rp 0</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small d-block">Jenis Simpanan</label>
                    <div class="btn-group" role="group" aria-label="Jenis simpanan">
                        <input type="radio" class="btn-check" name="jenis" id="jenisPokok" value="pokok" @checked($jenisAwal === 'pokok')>
                        <label class="btn btn-outline-dark" for="jenisPokok">Simpanan Pokok</label>
                        <input type="radio" class="btn-check" name="jenis" id="jenisLain" value="sukarela" @checked($jenisAwal === 'sukarela')>
                        <label class="btn btn-outline-dark" for="jenisLain">Simpanan Lainnya</label>
                    </div>
                    <div id="peringatan" class="small text-warning-emphasis mt-2" style="display:none"></div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-5">
                        <label class="form-label fw-bold small">Tanggal Setoran</label>
                        <input type="date" name="tanggal" id="tanggal" class="form-control"
                               value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
                    </div>
                    <div class="col-sm-7">
                        <label class="form-label fw-bold small">Nominal</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" inputmode="numeric" id="nominalTampil" class="form-control text-end"
                                   autocomplete="off" placeholder="0">
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Keterangan</label>
                    <input type="text" name="keterangan" id="keterangan" class="form-control" maxlength="255"
                           value="{{ old('keterangan') }}" placeholder="Opsional...">
                </div>

                <div id="galat" class="alert alert-danger py-2 small" style="display:none"></div>

                <div class="d-flex justify-content-end">
                    <button type="submit" id="tombolSimpan" class="tb tb-ungu"><i class="bi bi-save"></i> Simpan Setoran</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6 d-flex">
        <div class="panel-dash panel-tabel w-100">
            <div class="judul">
                <span>Setoran Terbaru</span>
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
                                <td class="text-nowrap">{{ $t->tanggal?->format('d/m/Y') }}</td>
                                <td><a href="{{ route('admin.simpanan-data.show', $t->user_id) }}" class="text-decoration-none">{{ $t->nama_anggota }}</a></td>
                                <td>{{ config('koperasi.jenis_singkat')[$t->jenis] }}</td>
                                <td class="text-end text-nowrap">Rp {{ number_format($t->nominal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr class="kosong"><td colspan="4" class="text-center text-muted py-4">Belum ada setoran.</td></tr>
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
    var pokokBawaan = {{ (int) config('koperasi.nominal.pokok') }};
    var form = document.getElementById('formSetor');
    var nominalEl = document.getElementById('nominal');
    var tampilEl = document.getElementById('nominalTampil');
    var galatEl = document.getElementById('galat');
    var peringatanEl = document.getElementById('peringatan');
    var radioPokok = document.getElementById('jenisPokok');
    var radioLain = document.getElementById('jenisLain');
    var tombolSimpan = document.getElementById('tombolSimpan');
    var terpilih = null;
    var kotak = pasangNominal(tampilEl, nominalEl);
    kotak.atur(parseInt(nominalEl.value, 10) || 0);

    function jenisDipilih() { return radioPokok.checked ? 'pokok' : 'sukarela'; }
    function labelJenis() { return radioPokok.checked ? 'Simpanan Pokok' : 'Simpanan Lainnya'; }

    function perbarui() {
        var kartu = document.getElementById('saldoKartu');
        var pesan = '';
        radioPokok.disabled = false;
        tombolSimpan.disabled = false;

        if (!terpilih) {
            kartu.style.display = 'none';
            peringatanEl.style.display = 'none';
            return;
        }
        ['pokok', 'wajib', 'shr', 'sukarela'].forEach(function (k) {
            kartu.querySelector('[data-saldo="' + k + '"]').textContent = rp(Math.max(terpilih.saldo[k], 0));
        });
        kartu.style.display = '';

        if (!terpilih.aktif) {
            pesan = 'Akun ini nonaktif, jadi tidak bisa menerima setoran.';
            tombolSimpan.disabled = true;
        } else if (terpilih.saldo.pokok > 0) {
            // Pokok hanya sekali: pindahkan ke Simpanan Lainnya
            radioPokok.disabled = true;
            if (radioPokok.checked) { radioLain.checked = true; kotak.atur(0); }
            pesan = 'Anggota ini sudah punya Simpanan Pokok (cukup dibayar sekali).';
        }
        peringatanEl.textContent = pesan;
        peringatanEl.style.display = pesan ? 'block' : 'none';
    }

    document.addEventListener('anggota-dipilih', function (e) { terpilih = e.detail; perbarui(); });

    [radioPokok, radioLain].forEach(function (r) {
        r.addEventListener('change', function () { kotak.atur(radioPokok.checked ? pokokBawaan : 0); });
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var nominal = parseInt(nominalEl.value, 10) || 0;
        galatEl.style.display = 'none';
        var galat = '';
        if (!terpilih) { galat = 'Pilih anggota terlebih dahulu.'; }
        else if (nominal < 1) { galat = 'Nominal wajib diisi.'; }
        else if (!document.getElementById('tanggal').value) { galat = 'Tanggal wajib diisi.'; }
        if (galat) { galatEl.textContent = galat; galatEl.style.display = 'block'; return; }

        var tgl = document.getElementById('tanggal').value.split('-').reverse().join('/');
        var baris = [['Anggota', terpilih.nama], ['Jenis', labelJenis()], ['Tanggal', tgl], ['Nominal', rp(nominal)]];
        var ket = document.getElementById('keterangan').value.trim();
        if (ket) { baris.push(['Keterangan', ket]); }
        bukaKonfirmasi('Simpan setoran ini?', baris, 'Ya, simpan', function () { form.submit(); });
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