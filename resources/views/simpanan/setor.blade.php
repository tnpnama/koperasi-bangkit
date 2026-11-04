@extends('layouts.app')

@section('title', 'Setor Simpanan')
@section('subtitle', 'Catat Simpanan Pokok dan Simpanan Lainnya (sukarela)')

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
            <div class="judul"><span>Form Setoran</span></div>

            <form method="POST" action="{{ route('admin.setoran.store') }}" class="px-3 pb-3">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-bold small">Cari Anggota</label>
                    @include('simpanan._pilih-anggota')
                </div>

                <div id="infoAnggota" class="alert alert-light border small" style="display:none"></div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Jenis Simpanan</label>
                    <select name="jenis" id="jenis" class="form-select">
                        <option value="pokok" @selected(old('jenis', 'pokok') === 'pokok')>Simpanan Pokok</option>
                        <option value="sukarela" @selected(old('jenis') === 'sukarela')>Simpanan Lainnya (sukarela)</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Tanggal Setoran</label>
                    <input type="date" name="tanggal" class="form-control"
                           value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Nominal (Rp)</label>
                    <input type="number" name="nominal" id="nominal" class="form-control" min="1" step="1"
                           value="{{ old('nominal', config('koperasi.nominal.pokok')) }}">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control" maxlength="255"
                           value="{{ old('keterangan') }}" placeholder="Opsional...">
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="tb tb-ungu"><i class="bi bi-save"></i> Simpan Setoran</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-dash" style="height:auto">
            <div class="judul"><span>Setoran Terbaru</span></div>
            <div class="table-responsive">
                <table class="table tabel-dash">
                    <thead><tr><th>Tanggal</th><th>Nama</th><th>Jenis</th><th>Nominal</th></tr></thead>
                    <tbody>
                        @forelse ($terbaru as $t)
                            <tr>
                                <td>{{ $t->tanggal?->format('d/m/Y') }}</td>
                                <td>{{ $t->nama_anggota }}</td>
                                <td>{{ config('koperasi.jenis_singkat')[$t->jenis] }}</td>
                                <td>Rp {{ number_format($t->nominal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada setoran.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    var pokokBawaan = {{ (int) config('koperasi.nominal.pokok') }};
    var jenisEl = document.getElementById('jenis');
    var nominalEl = document.getElementById('nominal');
    var infoEl = document.getElementById('infoAnggota');
    var terpilih = null;

    function rp(n) { return 'Rp ' + n.toLocaleString('id-ID'); }

    function perbaruiInfo() {
        if (!terpilih) { infoEl.style.display = 'none'; return; }
        var s = terpilih.saldo;
        var teks = 'Saldo ' + terpilih.nama + ' — Pokok: ' + rp(s.pokok) + ' • Wajib: ' + rp(s.wajib) +
                   ' • SHR: ' + rp(s.shr) + ' • Lainnya: ' + rp(s.sukarela);
        if (jenisEl.value === 'pokok' && s.pokok > 0) {
            teks += '  ⚠ Anggota ini sudah memiliki Simpanan Pokok.';
        }
        infoEl.textContent = teks;
        infoEl.style.display = 'block';
    }

    document.addEventListener('anggota-dipilih', function (e) {
        terpilih = e.detail;
        perbaruiInfo();
    });

    jenisEl.addEventListener('change', function () {
        nominalEl.value = jenisEl.value === 'pokok' ? pokokBawaan : '';
        perbaruiInfo();
    });
</script>
@endsection