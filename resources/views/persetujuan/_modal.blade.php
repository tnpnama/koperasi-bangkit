{{-- Modal "Setujui & Cairkan" dan "Tolak". Tombol pemicu: class btn-setujui / btn-tolak. --}}
<div class="modal fade" id="modalSetujui" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Setujui &amp; Cairkan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3"><strong data-isi="nama"></strong> · Pinjaman <span data-isi="jenis"></span> <strong data-isi="nominal"></strong></p>
                <div class="alert alert-warning py-2 small" data-darurat>
                    <strong>Mendahului antrean.</strong> Yang dilewati: <span data-isi="lewati"></span>
                    <label class="form-label fw-bold small mt-2 mb-1">Alasan mendahulukan (wajib)</label>
                    <input type="text" name="alasan_prioritas" class="form-control" maxlength="255" placeholder="Contoh: biaya rumah sakit">
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label fw-bold small">Tanggal pencairan</label>
                        <input type="date" name="tanggal" class="form-control" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold small">Cara pencairan</label>
                        <select name="metode" class="form-select">
                            @foreach (\App\Support\Penagihan::METODE_CAIR as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold small">Catatan <span class="fw-normal text-muted">(opsional)</span></label>
                        <input type="text" name="catatan" class="form-control" maxlength="255">
                    </div>
                </div>
                <p class="small text-muted mt-3 mb-0">Jadwal cicilan langsung dibuat dan tidak bisa dibatalkan.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Periksa lagi</button>
                <button type="submit" class="tb tb-ungu">Ya, setujui &amp; cairkan</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalTolak" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Tolak pengajuan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p><strong data-isi="nama"></strong></p>
                <label class="form-label fw-bold small">Alasan penolakan (wajib)</label>
                <textarea name="catatan" class="form-control" rows="3" maxlength="500" required></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Kembali</button>
                <button type="submit" class="btn btn-danger">Tolak pengajuan</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('click', function (e) {
    var t = e.target.closest('.btn-setujui, .btn-tolak');
    if (!t) { return; }
    var el = document.getElementById(t.classList.contains('btn-setujui') ? 'modalSetujui' : 'modalTolak');
    var f = el.querySelector('form');
    f.reset();
    f.action = t.dataset.url;
    el.querySelectorAll('[data-isi]').forEach(function (s) { s.textContent = t.dataset[s.dataset.isi] || ''; });
    var darurat = el.querySelector('[data-darurat]');
    if (darurat) {
        darurat.style.display = t.dataset.lewati ? '' : 'none';
        darurat.querySelector('input').required = !!t.dataset.lewati;
    }
    bootstrap.Modal.getOrCreateInstance(el).show();
});
</script>
