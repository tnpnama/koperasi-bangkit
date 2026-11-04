@php
    $terkunci = $terkunci ?? [];
    $jenisNilai   = old('jenis', request('jenis', 'bulanan'));
    $nominalNilai = old('nominal', request('nominal'));
    $tenorNilai   = old('tenor', request('tenor'));

    // Kalau jenis yang dipilih sedang terkunci, pindah ke jenis lainnya
    if (isset($terkunci[$jenisNilai])) {
        $jenisNilai = $jenisNilai === 'bulanan' ? 'sebrakan' : 'bulanan';
    }
@endphp

<div class="mb-3">
    <label class="form-label fw-bold small">Jenis Pinjaman</label>
    <select name="jenis" id="jenis" class="form-select">
        <option value="bulanan" @selected($jenisNilai === 'bulanan') @disabled(isset($terkunci['bulanan']))>
            Pinjaman Bulanan (dicicil tiap bulan)
        </option>
        <option value="sebrakan" @selected($jenisNilai === 'sebrakan') @disabled(isset($terkunci['sebrakan']))>
            Pinjaman Sebrakan (maks. {{ config('pinjaman.sebrakan.tenor_maks') }} bulan, bayar kapan saja)
        </option>
    </select>
</div>

<div class="mb-3">
    <label class="form-label fw-bold small">Nominal Pinjaman (Rp)</label>
    <input type="number" name="nominal" id="nominal" class="form-control" step="1"
           min="{{ config('pinjaman.min_nominal') }}" max="{{ config('pinjaman.maks_nominal') }}"
           value="{{ $nominalNilai }}" placeholder="Contoh: 3000000">
    <div class="form-text">
        Antara Rp {{ number_format(config('pinjaman.min_nominal'), 0, ',', '.') }}
        dan Rp {{ number_format(config('pinjaman.maks_nominal'), 0, ',', '.') }}.
    </div>
</div>

<div class="mb-3">
    <label class="form-label fw-bold small" id="labelTenor">Lama cicilan (bulan)</label>
    <input type="number" name="tenor" id="tenor" class="form-control" step="1" min="1"
           value="{{ $tenorNilai }}" placeholder="Contoh: 10">
    <div class="form-text" id="infoTenor"></div>
</div>

<script>
(function () {
    var tingkat = @json(config('pinjaman.bulanan.tenor_maks'));
    var sebrakanMaks = {{ (int) config('pinjaman.sebrakan.tenor_maks') }};
    var jenisEl = document.getElementById('jenis');
    var nominalEl = document.getElementById('nominal');
    var tenorEl = document.getElementById('tenor');
    var labelEl = document.getElementById('labelTenor');
    var infoEl = document.getElementById('infoTenor');

    function maksimal() {
        if (jenisEl.value === 'sebrakan') { return sebrakanMaks; }
        var n = parseInt(nominalEl.value, 10) || 0;
        var batas = Object.keys(tingkat).map(Number).sort(function (a, b) { return a - b; });
        for (var i = 0; i < batas.length; i++) {
            if (n <= batas[i]) { return tingkat[batas[i]]; }
        }
        return tingkat[batas[batas.length - 1]];
    }

    function perbarui() {
        var m = maksimal();
        if (jenisEl.value === 'sebrakan') {
            labelEl.textContent = 'Batas waktu pelunasan (bulan)';
            infoEl.textContent = 'Maksimal ' + m + ' bulan. Boleh dilunasi atau dicicil kapan saja sebelum batas waktu.';
        } else {
            labelEl.textContent = 'Lama cicilan (bulan)';
            infoEl.textContent = 'Untuk nominal ini, maksimal ' + m + ' bulan. Semakin besar pinjaman, semakin lama cicilan yang diizinkan.';
        }
        tenorEl.max = m;
    }

    jenisEl.addEventListener('change', perbarui);
    nominalEl.addEventListener('input', perbarui);
    perbarui();
})();
</script>