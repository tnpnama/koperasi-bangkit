@extends('layouts.app')

@section('title', 'Tarik Simpanan')
@section('subtitle', 'Proses penarikan simpanan anggota')

@section('content')
@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif
@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $pesan) <li>{{ $pesan }}</li> @endforeach
        </ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-6">
        <div class="panel-dash" style="height:auto">
            <div class="judul"><span>Form Penarikan Simpanan</span></div>

            <form method="POST" action="{{ route('admin.penarikan.store') }}" class="px-3 pb-3" id="formTarik">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-bold small">Cari Anggota</label>
                    @include('simpanan._pilih-anggota')
                </div>

                <div id="infoAnggota" class="alert alert-light border small mb-3" style="display:none; white-space:pre-line"></div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Jenis Simpanan yang Ditarik</label>
                    <select name="jenis" id="jenis" class="form-select">
                        @foreach (config('koperasi.jenis_simpanan') as $kode => $nama)
                            <option value="{{ $kode }}" @selected(old('jenis') === $kode)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="peringatan" class="alert alert-warning py-2 small" style="display:none; white-space:pre-line"></div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Tanggal Penarikan</label>
                    <input type="date" name="tanggal" class="form-control"
                           value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Jumlah Penarikan (Rp)</label>
                    <div class="input-group">
                        <input type="number" name="nominal" id="nominal" class="form-control" min="1" step="1"
                               value="{{ old('nominal') }}" placeholder="Masukkan nominal...">
                        <button type="button" id="tarikSemua" class="btn btn-outline-dark">Tarik semua saldo</button>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Keterangan / Alasan Penarikan</label>
                    <textarea name="keterangan" class="form-control" rows="3" maxlength="255"
                              placeholder="Contoh: pensiun, pindah tugas ke sekolah lain...">{{ old('keterangan') }}</textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.penarikan.index') }}" class="btn btn-outline-dark">Batal</a>
                    <button type="submit" class="tb tb-ungu"><i class="bi bi-cash-coin"></i> Proses Penarikan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-dash" style="height:auto">
            <div class="judul"><span>Penarikan Terbaru</span></div>
            <div class="table-responsive">
                <table class="table tabel-dash">
                    <thead><tr><th>Tanggal</th><th>Nama</th><th>Jenis</th><th>Nominal</th></tr></thead>
                    <tbody>
                        @forelse ($terbaru as $t)
                            <tr>
                                <td>{{ $t->tanggal->format('d/m/Y') }}</td>
                                <td>{{ $t->nama_anggota }}</td>
                                <td>{{ config('koperasi.jenis_singkat')[$t->jenis] }}</td>
                                <td class="text-danger fw-semibold">-Rp {{ number_format($t->nominal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada penarikan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    var labelJenis = @json(config('koperasi.jenis_simpanan'));
    var form = document.getElementById('formTarik');
    var jenisEl = document.getElementById('jenis');
    var nominalEl = document.getElementById('nominal');
    var infoEl = document.getElementById('infoAnggota');
    var peringatanEl = document.getElementById('peringatan');
    var terpilih = null;

    function rp(n) { return 'Rp ' + n.toLocaleString('id-ID'); }

    function perbarui() {
        var opsi = jenisEl.options;
        var i, k, s;

        // Tulis saldo di tiap pilihan, dan matikan jenis yang saldonya kosong
        for (i = 0; i < opsi.length; i++) {
            k = opsi[i].value;
            if (terpilih) {
                s = Math.max(terpilih.saldo[k], 0);
                opsi[i].textContent = labelJenis[k] + ' — saldo ' + rp(s);
                opsi[i].disabled = s <= 0;
            } else {
                opsi[i].textContent = labelJenis[k];
                opsi[i].disabled = false;
            }
        }

        if (!terpilih) {
            infoEl.style.display = 'none';
            peringatanEl.style.display = 'none';
            nominalEl.removeAttribute('max');
            return;
        }

        // Kalau pilihan sekarang kosong, pindah ke jenis pertama yang punya saldo
        if (opsi[jenisEl.selectedIndex].disabled) {
            for (i = 0; i < opsi.length; i++) {
                if (!opsi[i].disabled) { jenisEl.selectedIndex = i; break; }
            }
        }

        var sd = terpilih.saldo;
        var teks = 'Saldo ' + terpilih.nama + '\n' +
            'Pokok: ' + rp(Math.max(sd.pokok, 0)) + ' • Wajib: ' + rp(Math.max(sd.wajib, 0)) +
            ' • SHR: ' + rp(Math.max(sd.shr, 0)) + ' • Lainnya: ' + rp(Math.max(sd.sukarela, 0)) + '\n' +
            'Total: ' + rp(Math.max(sd.total, 0));
        if (sd.total <= 0) { teks += '\n⚠ Anggota ini tidak memiliki saldo simpanan.'; }
        infoEl.textContent = teks;
        infoEl.style.display = 'block';

        var jenis = jenisEl.value;
        var peringatan = '';
        if (!terpilih.aktif) {
            peringatan = 'Akun ini nonaktif. Penarikan di sini untuk menyelesaikan saldo anggota yang sudah keluar.';
        } else if (jenis === 'pokok' || jenis === 'wajib') {
            peringatan = 'Simpanan Pokok dan Wajib umumnya hanya ditarik saat anggota keluar dari koperasi. Pastikan sesuai aturan koperasi.';
        }
        peringatanEl.textContent = peringatan;
        peringatanEl.style.display = peringatan ? 'block' : 'none';

        nominalEl.max = Math.max(sd[jenis], 0);
    }

    document.addEventListener('anggota-dipilih', function (e) {
        terpilih = e.detail;
        perbarui();
    });

    jenisEl.addEventListener('change', perbarui);

    document.getElementById('tarikSemua').addEventListener('click', function () {
        if (!terpilih) { return; }
        var s = terpilih.saldo[jenisEl.value];
        if (s > 0) { nominalEl.value = s; }
    });

    form.addEventListener('submit', function (e) {
        if (!terpilih) {
            alert('Pilih anggota terlebih dahulu.');
            e.preventDefault();
            return;
        }
        var nominal = parseInt(nominalEl.value, 10) || 0;
        var pesan = 'Proses penarikan ' + labelJenis[jenisEl.value] + ' sebesar ' + rp(nominal) +
                    ' untuk ' + terpilih.nama + '?';
        if (!confirm(pesan)) { e.preventDefault(); }
    });
</script>
@endsection