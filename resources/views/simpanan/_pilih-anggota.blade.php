<div class="position-relative">
    <input type="text" id="cariAnggota" class="form-control" placeholder="Ketik nama atau NIP..." autocomplete="off">
    <input type="hidden" name="user_id" id="userId" value="{{ old('user_id', $terpilihId ?? '') }}">
    <div id="hasilAnggota" class="list-group position-absolute w-100 shadow"
         style="z-index:30; max-height:260px; overflow-y:auto; display:none;"></div>
</div>

<script>
(function () {
    var data = @json($daftarAnggota);
    var kotak = document.getElementById('cariAnggota');
    var idEl = document.getElementById('userId');
    var hasil = document.getElementById('hasilAnggota');

    function kabari(a) {
        document.dispatchEvent(new CustomEvent('anggota-dipilih', { detail: a }));
    }

    function pilih(a) {
        idEl.value = a.id;
        kotak.value = a.nama;
        hasil.style.display = 'none';
        kabari(a);
    }

    function tampilkan() {
        var kata = kotak.value.trim().toLowerCase();
        hasil.innerHTML = '';

        var cocok = data.filter(function (a) {
            return kata === '' || a.nama.toLowerCase().indexOf(kata) !== -1 || (a.nip && a.nip.indexOf(kata) !== -1);
        }).slice(0, 30);

        if (cocok.length === 0) {
            var kosong = document.createElement('div');
            kosong.className = 'list-group-item text-muted small';
            kosong.textContent = 'Anggota tidak ditemukan';
            hasil.appendChild(kosong);
        }

        cocok.forEach(function (a) {
            var item = document.createElement('button');
            item.type = 'button';
            item.className = 'list-group-item list-group-item-action py-2';

            var nama = document.createElement('div');
            nama.textContent = a.nama + (a.aktif ? '' : '  (nonaktif)');
            var info = document.createElement('small');
            info.className = 'text-muted';
            info.textContent = a.nip ? 'NIP ' + a.nip : 'Tanpa NIP (Non-ASN)';

            item.appendChild(nama);
            item.appendChild(info);
            item.addEventListener('mousedown', function (e) { e.preventDefault(); pilih(a); });
            hasil.appendChild(item);
        });

        hasil.style.display = 'block';
    }

    kotak.addEventListener('input', function () {
        idEl.value = '';
        kabari(null);
        tampilkan();
    });
    kotak.addEventListener('focus', tampilkan);
    kotak.addEventListener('blur', function () {
        setTimeout(function () { hasil.style.display = 'none'; }, 150);
    });

    // Kalau halaman dimuat ulang karena ada error, pulihkan pilihan sebelumnya
    document.addEventListener('DOMContentLoaded', function () {
        if (idEl.value) {
            var awal = data.filter(function (a) { return String(a.id) === String(idEl.value); })[0];
            if (awal) { pilih(awal); }
        }
    });
})();
</script>