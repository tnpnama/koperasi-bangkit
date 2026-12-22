@extends('layouts.app')

@section('title', 'Pembayaran Cicilan')
@section('subtitle', 'Catat pembayaran cicilan atau pelunasan pinjaman anggota')

@section('content')
    @include('simpanan._gaya')
    @php
        $rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.');
        $sumber = \App\Support\Penagihan::SUMBER;
    @endphp

    @if (session('sukses'))
    <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
    @if (session('error'))
    <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif
    @if ($errors->any())
        <div class="alert alert-danger py-2">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $e)
                <li>{{ $e }}</li> @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 baris-tinggi">
        <div class="col-lg-5 kolom-form">
            <div class="panel-dash">
                <div class="judul"><span>Catat Pembayaran</span></div>

                <form method="POST" action="{{ route('admin.pembayaran.simpan') }}" id="formBayar" class="p-3">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold small mb-1">Anggota (yang punya pinjaman aktif)</label>
                            @include('simpanan._pilih-anggota', ['userIdAwal' => $userIdAwal])
                            @if (count($daftarAnggota) === 0)
                                <div class="small text-muted mt-1">Belum ada anggota yang memiliki pinjaman aktif.</div>
                            @endif
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold small mb-1">Pinjaman</label>
                            <select name="pinjaman_id" id="pinjamanId" class="form-select" disabled>
                                <option value="">— pilih anggota dulu —</option>
                            </select>
                        </div>
                    </div>

                    <div id="kotakInfo" class="border rounded p-3 mt-3" style="display:none; background:#fafafa">
                        <div class="row g-2 text-center">
                            <div class="col-6">
                                <div class="small text-muted">Sisa tagihan</div>
                                <div class="fw-bold" id="infoTagihan">-</div>
                            </div>
                            <div class="col-6">
                                <div class="small text-muted">Denda per tanggal ini</div>
                                <div class="fw-bold" id="infoDenda">-</div>
                            </div>
                            <div class="col-6">
                                <div class="small text-muted">Total harus dibayar</div>
                                <div class="fw-bold" id="infoTotal">-</div>
                            </div>
                            <div class="col-6">
                                <div class="small text-muted">Jatuh tempo berikutnya</div>
                                <div class="fw-bold" id="infoTempo">-</div>
                            </div>
                        </div>
                        <div id="infoTelat" class="small text-danger mt-2" style="display:none">
                            <i class="bi bi-exclamation-triangle-fill"></i> Ada cicilan yang terlambat, denda sudah dihitung
                            di atas.
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-sm-6">
                            <label class="form-label fw-bold small mb-1">Tanggal pembayaran</label>
                            <input type="date" name="tanggal" id="tanggal" class="form-control"
                                value="{{ old('tanggal', today()->toDateString()) }}" max="{{ today()->toDateString() }}"
                                required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-bold small mb-1">Jumlah dibayar (Rp)</label>
                            <input type="text" name="jumlah" id="jumlah" class="form-control" inputmode="numeric"
                                value="{{ old('jumlah') }}" placeholder="0" autocomplete="off" required>
                            <div class="mt-1 d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-outline-dark btn-sm" id="isiAnjuran" disabled>Isi
                                    sesuai anjuran</button>
                                <button type="button" class="btn btn-outline-dark btn-sm" id="isiLunas" disabled>Lunasi
                                    semua</button>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold small mb-1">Cara pembayaran</label>
                            <select name="sumber" class="form-select" required>
                                @foreach ($sumber as $k => $v)
                                    <option value="{{ $k }}" @selected(old('sumber', 'potong_gaji') === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold small mb-1">Keterangan (boleh kosong)</label>
                            <input type="text" name="keterangan" class="form-control" maxlength="255"
                                value="{{ old('keterangan') }}">
                        </div>
                    </div>

                    <div class="small text-muted mt-3">
                        Uang yang masuk dipakai untuk membayar denda lebih dulu, lalu cicilan yang paling lama.
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="tb tb-ungu"><i class="bi bi-save"></i> Simpan Pembayaran</button>
                    </div>
                </form>
            </div>

        </div>
        <div class="col-lg-7">
            <div class="panel-dash panel-tabel">
                <div class="judul">
                    <span>Riwayat Pembayaran</span>
                    <form method="GET"><input type="month" name="bulan" class="form-control form-control-sm"
                            value="{{ $bulan }}" max="{{ today()->format('Y-m') }}" onchange="this.form.submit()"
                            aria-label="Bulan"></form>
                </div>
                <div class="gulung-tabel">
                    <table class="table tabel-dash">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Nama</th>
                                <th>Jenis</th>
                                <th>Jumlah</th>
                                <th>Cicilan</th>
                                <th>Denda</th>
                                <th>Cara</th>
                                <th>Dicatat Oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayat as $b)
                                <tr>
                                    <td class="text-nowrap">{{ $b->tanggal->format('d/m/Y') }}</td>
                                    <td>
                                        @if ($b->pinjaman)
                                            <a href="{{ route('admin.pinjaman.show', $b->pinjaman_id) }}"
                                                class="text-decoration-none">{{ $b->nama_anggota }}</a>
                                        @else
                                            {{ $b->nama_anggota }}
                                        @endif
                                    </td>
                                    <td>{{ $b->pinjaman?->labelJenis() ?? '-' }}</td>
                                    <td class="fw-semibold">{{ $rp($b->jumlah) }}</td>
                                    <td>{{ $rp($b->untuk_tagihan) }}</td>
                                    <td>{{ $b->untuk_denda > 0 ? $rp($b->untuk_denda) : '-' }}</td>
                                    <td>{{ $sumber[$b->sumber] ?? $b->sumber }}</td>
                                    <td>{{ $b->dicatat_oleh_nama }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Belum ada pembayaran pada bulan ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="px-3 py-2 d-flex justify-content-between fw-bold small"
                    style="background:#f5f5fa; border-top:1px solid var(--garis)">
                    <span>JUMLAH</span><span>{{ $rp($riwayat->sum('jumlah')) }}</span>
                </div>
            </div>
        </div>
    </div>
    @include('simpanan._modal-konfirmasi')
    @include('simpanan._skrip')

    <script>
        (function () {
            var daftar = @json($daftarAnggota);
            var pinjamanAwal = @json($pinjamanAwal ?? old('pinjaman_id'));
            var urlPratinjau = @json(route('admin.pembayaran.pratinjau'));

            var pilih = document.getElementById('pinjamanId');
            var tgl = document.getElementById('tanggal');
            var jumlah = document.getElementById('jumlah');
            var kotak = document.getElementById('kotakInfo');
            var btnAnjuran = document.getElementById('isiAnjuran');
            var btnLunas = document.getElementById('isiLunas');
            var terakhir = null;   // hasil pratinjau terakhir
            var nomor = 0;         // penanda permintaan, untuk membuang jawaban yang sudah usang
            function titik() {
                var angka = jumlah.value.replace(/\D/g, '');
                jumlah.value = angka ? Number(angka).toLocaleString('id-ID') : '';
            }
            jumlah.addEventListener('input', titik);
            titik();

            function rp(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); }

            function kosongkan() {
                terakhir = null;
                kotak.style.display = 'none';
                btnAnjuran.disabled = true;
                btnLunas.disabled = true;
            }

            function isiPilihan(a) {
                pilih.innerHTML = '';
                if (!a) {
                    pilih.disabled = true;
                    var o = document.createElement('option');
                    o.value = ''; o.textContent = '— pilih anggota dulu —';
                    pilih.appendChild(o);
                    kosongkan();
                    return;
                }
                pilih.disabled = false;
                a.pinjaman.forEach(function (p) {
                    var o = document.createElement('option');
                    o.value = p.id; o.textContent = p.label;
                    pilih.appendChild(o);
                });
                if (pinjamanAwal) {
                    pilih.value = String(pinjamanAwal);
                    pinjamanAwal = null;
                }
                muat();
            }

            function muat() {
                if (!pilih.value) { kosongkan(); return; }
                var saya = ++nomor;
                var url = urlPratinjau + '?pinjaman=' + encodeURIComponent(pilih.value) + '&tanggal=' + encodeURIComponent(tgl.value);
                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (d) {
                        if (saya !== nomor) { return; }
                        if (!d.ok) { kosongkan(); return; }
                        terakhir = d;
                        document.getElementById('infoTagihan').textContent = rp(d.tagihan);
                        document.getElementById('infoDenda').textContent = rp(d.denda);
                        document.getElementById('infoTotal').textContent = rp(d.total);
                        document.getElementById('infoTempo').textContent = d.tempo_berikut || '-';
                        document.getElementById('infoTelat').style.display = d.terlambat ? 'block' : 'none';
                        if (d.tanggal_minimal) { tgl.min = d.tanggal_minimal; }
                        kotak.style.display = 'block';
                        btnAnjuran.disabled = false;
                        btnLunas.disabled = false;
                    })
                    .catch(function () { if (saya === nomor) { kosongkan(); } });
            }

            document.addEventListener('anggota-dipilih', function (e) {
                var a = e.detail ? daftar.filter(function (x) { return x.id === e.detail.id; })[0] : null;
                isiPilihan(a);
            });
            pilih.addEventListener('change', muat);
            tgl.addEventListener('change', muat);

            btnAnjuran.addEventListener('click', function () { if (terakhir) { jumlah.value = terakhir.anjuran; titik(); } });
            btnLunas.addEventListener('click', function () { if (terakhir) { jumlah.value = terakhir.total; titik(); } });

            document.getElementById('formBayar').addEventListener('submit', function (e) {
                if (!pilih.value) { e.preventDefault(); alert('Pilih anggota dan pinjamannya dulu.'); return; }
                e.preventDefault();
                var form = this;
                var bayar = Number(jumlah.value.replace(/\D/g, ''));
                var baris = [
                    ['Anggota', document.getElementById('cariAnggota').value],
                    ['Pinjaman', pilih.options[pilih.selectedIndex].textContent],
                    ['Tanggal', tgl.value],
                    ['Jumlah dibayar', rp(bayar)]
                ];
                if (terakhir) { baris.push(['Sisa setelah bayar', rp(Math.max(terakhir.total - bayar, 0))]); }
                bukaKonfirmasi('Periksa pembayaran', baris, 'Ya, simpan', function () { form.submit(); });
            });
        })();
    </script>
@endsection