{{-- Tabel bersama Transaksi Pinjaman: tab, pencarian langsung, saringan jenis, urut kolom, nomor, dan jumlah. --}}
@include('simpanan._gaya')
<script>
(function () {
    var area = document.querySelector('.tabel-pintar');
    var tab = area.querySelectorAll('[data-pane]');
    var cari = area.querySelector('.cari');
    var jenis = area.querySelector('.saring-jenis');
    var aktif = area.querySelector('[data-pane].active') || tab[0];

    function saring() {
        var kata = cari.value.trim().toLowerCase();
        tab.forEach(function (t) {
            var pane = document.getElementById(t.dataset.pane), n = 0, jumlah = {};
            pane.querySelectorAll('tbody tr[data-nama]').forEach(function (tr) {
                var ok = tr.dataset.nama.indexOf(kata) !== -1
                    && (!jenis || !jenis.value || tr.dataset.jenis === jenis.value)
                    && (!t.dataset.filter || tr.dataset.tab.split(' ').indexOf(t.dataset.filter) !== -1);
                if (ok) {
                    n++;
                    pane.querySelectorAll('[data-jumlah]').forEach(function (s) {
                        var k = s.dataset.jumlah;
                        jumlah[k] = (jumlah[k] || 0) + Number(tr.getAttribute('data-' + k));
                    });
                }
                // Satu tabel bisa dipakai beberapa tab, jadi hanya tab aktif yang mengatur baris
                if (t === aktif) {
                    tr.style.display = ok ? '' : 'none';
                    if (ok) { tr.querySelector('.no').textContent = n; }
                }
            });
            t.querySelector('.badge').textContent = n;
            if (t === aktif) {
                pane.querySelector('.kosong').style.display = n ? 'none' : '';
                pane.querySelectorAll('[data-jumlah]').forEach(function (s) {
                    s.textContent = 'Rp ' + (jumlah[s.dataset.jumlah] || 0).toLocaleString('id-ID');
                });
            }
        });
    }

    tab.forEach(function (t) {
        t.addEventListener('click', function () {
            aktif = t;
            tab.forEach(function (x) { x.classList.toggle('active', x === t); });
            tab.forEach(function (x) { document.getElementById(x.dataset.pane).style.display = 'none'; });
            document.getElementById(t.dataset.pane).style.display = '';
            saring();
        });
    });

    area.querySelectorAll('th.bisa-urut').forEach(function (th) {
        th.addEventListener('click', function () {
            var tbody = th.closest('table').tBodies[0], k = 'data-' + th.dataset.k;
            var naik = th.getAttribute('aria-sort') !== 'ascending';
            var baris = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-nama]'));
            baris.sort(function (a, b) {
                var h = a.getAttribute(k).localeCompare(b.getAttribute(k), 'id', { numeric: true });
                return naik ? h : -h;
            });
            baris.forEach(function (tr) { tbody.insertBefore(tr, tbody.querySelector('.kosong')); });
            th.closest('tr').querySelectorAll('th.bisa-urut').forEach(function (x) {
                x.removeAttribute('aria-sort');
                x.classList.toggle('aktif', x === th);
                x.querySelector('i').className = 'bi ' + (x === th ? (naik ? 'bi-caret-up-fill' : 'bi-caret-down-fill') : 'bi-arrow-down-up');
            });
            th.setAttribute('aria-sort', naik ? 'ascending' : 'descending');
            saring();
        });
    });

    cari.addEventListener('input', saring);
    if (jenis) { jenis.addEventListener('change', saring); }
    aktif.click();
})();
</script>
