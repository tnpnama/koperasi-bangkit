<script>
    // Tombol Tolak: tanya alasannya dulu, lalu kirim bersama formulir
    document.querySelectorAll('.form-tolak').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            var alasan = prompt('Alasan menolak pengajuan ' + f.dataset.nama + ' (wajib diisi):');
            if (!alasan || !alasan.trim()) {
                e.preventDefault();
                return;
            }
            f.querySelector('[name=catatan]').value = alasan.trim();
        });
    });
</script>
