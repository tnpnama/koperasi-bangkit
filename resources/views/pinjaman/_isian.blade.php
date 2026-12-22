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
    <input type="text" inputmode="numeric" name="nominal" id="nominal" class="form-control" autocomplete="off" id="nominal" class="form-control" step="1"
           min="{{ config('pinjaman.min_nominal') }}" max="{{ config('pinjaman.maks_nominal') }}"
           value="{{ $nominalNilai }}" placeholder="Contoh: 3.000.000">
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
    var tetap = {{ (int) config('pinjaman.bulanan.tenor') }};
    var sebrakanMaks = {{ (int) config('pinjaman.sebrakan.tenor_maks') }};
    var jenisEl = document.getElementById('jenis');
    var tenorEl = document.getElementById('tenor');
    var labelEl = document.getElementById('labelTenor');
    var infoEl = document.getElementById('infoTenor');

    function perbarui() {
        var sebrakan = jenisEl.value === 'sebrakan';
        labelEl.textContent = sebrakan ? 'Batas waktu pelunasan (bulan)' : 'Lama cicilan (bulan)';
        infoEl.textContent = sebrakan
            ? 'Maksimal ' + sebrakanMaks + ' bulan. Boleh dilunasi atau dicicil kapan saja sebelum batas waktu.'
            : 'Pinjaman Bulanan selalu dicicil ' + tetap + ' kali.';
        tenorEl.max = sebrakan ? sebrakanMaks : tetap;
        tenorEl.readOnly = !sebrakan;
        if (!sebrakan) { tenorEl.value = tetap; }
        else if (+tenorEl.value > sebrakanMaks) { tenorEl.value = sebrakanMaks; }
    }

    var nominalEl = document.getElementById('nominal');
    function titik() {
        var angka = nominalEl.value.replace(/\D/g, '');
        nominalEl.value = angka ? Number(angka).toLocaleString('id-ID') : '';
    }
    nominalEl.addEventListener('input', titik);
    titik();

    jenisEl.addEventListener('change', perbarui);
    perbarui();
})();
</script>
