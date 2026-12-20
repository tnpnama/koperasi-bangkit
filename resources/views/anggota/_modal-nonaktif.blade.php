<div class="modal fade" id="modalNonaktif" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formNonaktif" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Nonaktifkan Akun</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3">Akun <strong id="namaNonaktif"></strong> tidak akan bisa login setelah dinonaktifkan. Data dan riwayatnya tetap tersimpan.</p>
                <p class="small text-muted mb-3">Syaratnya: simpanan sudah ditarik semua, pinjaman sudah lunas, dan tidak ada yang tertunggak. Kalau belum terpenuhi, sistem akan menolak dan menjelaskan apa yang belum beres.</p>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Alasan</label>
                    <select name="alasan" id="alasanNonaktif" class="form-select" required>
                        <option value="">Pilih alasan...</option>
                        @foreach (config('koperasi.alasan_nonaktif') as $a)
                            <option value="{{ $a }}">{{ $a }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-1">
                    <label class="form-label fw-bold small">
                        Catatan <span id="infoCatatan" class="text-muted fw-normal">(opsional)</span>
                    </label>
                    <textarea name="catatan" id="catatanNonaktif" class="form-control" rows="3" maxlength="255"
                              placeholder="Contoh: pindah tugas ke SMKN 2 Ciamis"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="tb tb-gelap">Nonaktifkan</button>
            </div>
        </form>
    </div>
</div>

<script>
    var modalNonaktif = document.getElementById('modalNonaktif');
    var alasanEl = document.getElementById('alasanNonaktif');
    var catatanEl = document.getElementById('catatanNonaktif');
    var infoEl = document.getElementById('infoCatatan');

    // Saat dibuka: isi nama dan alamat tujuan sesuai tombol yang diklik
    modalNonaktif.addEventListener('show.bs.modal', function (e) {
        var tombol = e.relatedTarget;
        document.getElementById('formNonaktif').action = tombol.dataset.url;
        document.getElementById('namaNonaktif').textContent = tombol.dataset.nama;
        alasanEl.value = '';
        catatanEl.value = '';
        catatanEl.required = false;
        infoEl.textContent = '(opsional)';
    });

    // Alasan "Lainnya" mewajibkan catatan
    alasanEl.addEventListener('change', function () {
        var wajib = alasanEl.value === 'Lainnya';
        catatanEl.required = wajib;
        infoEl.textContent = wajib ? '(wajib diisi)' : '(opsional)';
    });
</script>