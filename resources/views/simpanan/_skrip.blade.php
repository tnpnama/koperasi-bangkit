{{-- Fungsi JS bersama: format rupiah + kotak nominal bertitik ribuan --}}
<script>
    function rp(n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); }

    // Kotak nominal: tampilan "1.250.000", nilai asli (angka) disimpan di input tersembunyi
    function pasangNominal(tampil, asli, saat) {
        function terapkan() {
            var angka = tampil.value.replace(/\D/g, '').replace(/^0+/, '').slice(0, 10);
            asli.value = angka;
            tampil.value = angka ? Number(angka).toLocaleString('id-ID') : '';
            if (saat) { saat(parseInt(angka, 10) || 0); }
        }
        tampil.addEventListener('input', terapkan);
        return {
            atur: function (n) { tampil.value = n ? String(n) : ''; terapkan(); }
        };
    }

    // Jendela ringkasan sebelum disimpan
    function bukaKonfirmasi(judul, baris, teksTombol, ya) {
        var el = document.getElementById('modalKonfirmasi');
        el.querySelector('.modal-title').textContent = judul;
        var dl = el.querySelector('#kfBaris');
        dl.innerHTML = '';
        baris.forEach(function (b) {
            var r = document.createElement('div');
            r.className = 'd-flex justify-content-between gap-3 py-1 border-bottom';
            var k = document.createElement('span'); k.className = 'text-muted'; k.textContent = b[0];
            var v = document.createElement('span'); v.className = 'fw-semibold text-end'; v.textContent = b[1];
            r.appendChild(k); r.appendChild(v); dl.appendChild(r);
        });
        var tombol = el.querySelector('#kfYa');
        tombol.disabled = false;
        tombol.textContent = teksTombol;
        tombol.onclick = function () { tombol.disabled = true; ya(); };
        bootstrap.Modal.getOrCreateInstance(el).show();
    }
</script>