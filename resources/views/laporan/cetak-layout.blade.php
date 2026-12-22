<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - {{ config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa') }}</title>
    <style>
        @page { size: A4 @yield('orientasi', 'portrait'); margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; color: #111; background: #eceef3; margin: 0; font-size: 13px; line-height: 1.45; }

        /* ===== Bagian layar saja (tidak ikut tercetak) ===== */
        .bilah { position: sticky; top: 0; background: #2f2145; color: #fff; padding: 10px 16px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; z-index: 5; }
        .bilah .judul-bilah { font-weight: 700; margin-right: 8px; }
        .bilah .tombol { background: #fff; color: #2f2145; border: 0; border-radius: 6px; padding: 7px 14px; font-weight: 600; text-decoration: none; cursor: pointer; font-size: 13px; }
        .bilah .tombol.utama { background: #e6b83c; }
        .bilah .tombol.hijau { background: #2e9e5b; color: #fff; }

        .ruang-kerja { display: flex; gap: 16px; align-items: flex-start; padding: 14px; justify-content: center; }
        .panel-samping { width: 300px; flex-shrink: 0; position: sticky; top: 62px; max-height: calc(100vh - 76px); overflow-y: auto; background: #fff; border-radius: 10px; box-shadow: 0 1px 6px #0002; padding: 14px; font-size: 13px; }
        .panel-samping h4 { font-size: 13px; margin: 14px 0 6px; text-transform: uppercase; letter-spacing: .03em; color: #6d3f80; }
        .panel-samping h4:first-child { margin-top: 0; }
        .panel-samping ul { margin: 0; padding-left: 18px; }
        .panel-samping label { display: flex; gap: 6px; align-items: flex-start; margin-bottom: 4px; cursor: pointer; }
        .panel-samping input[type=text] { width: 100%; padding: 5px 8px; border: 1px solid #ccc; border-radius: 6px; font-size: 13px; }
        .kotak-peringatan { background: #fff8e1; border: 1px solid #e6c36a; border-radius: 8px; padding: 8px 10px 8px 26px; margin-bottom: 6px; }
        .kotak-peringatan.merah { background: #fdecea; border-color: #e5a29b; }
        .kotak-info { background: #eef6ff; border: 1px solid #b9d6f5; border-radius: 8px; padding: 8px 10px; }
        .panel-samping .kecil { color: #666; font-size: 12px; }

        .kertas { background: #fff; width: 210mm; max-width: 100%; padding: 14mm; box-shadow: 0 1px 6px #0002; }
        .kertas.lebar { width: 297mm; }

        /* Teks yang boleh disunting tampak jelas di layar */
        .sunting { outline: 1px dashed transparent; border-radius: 3px; }
        .sunting:hover { outline-color: #b9a3d1; background: #faf7fd; }
        .sunting:focus { outline: 2px solid #6d3f80; background: #fdfbff; }
        .kunci { background: #f0f0f4; border-radius: 3px; padding: 0 2px; }
        .tersembunyi { display: none !important; }

        /* ===== Isi kertas ===== */
        .kop { display: flex; align-items: center; gap: 14px; border-bottom: 3px double #111; padding-bottom: 10px; margin-bottom: 14px; }
        .kop img { height: 64px; }
        .kop .nama { font-size: 18px; font-weight: 700; text-transform: uppercase; }
        .kop .sekolah { font-size: 13px; }

        h1 { font-size: 17px; text-align: center; margin: 4px 0 2px; text-transform: uppercase; }
        .periode { text-align: center; margin-bottom: 14px; color: #333; }
        h2 { font-size: 14px; margin: 16px 0 6px; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #555; padding: 4px 7px; vertical-align: top; }
        th { background: #e9e9f1; text-align: left; }
        td.angka, th.angka { text-align: right; white-space: nowrap; }
        td.tgl, th.tgl { text-align: center; white-space: nowrap; }
        tr.jumlah td { font-weight: 700; background: #f4f4f8; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }

        .catatan { font-size: 12px; color: #333; margin-top: 8px; }
        .catatan p { margin: 2px 0; }

        .kota-tgl { text-align: right; margin-top: 22px; }
        .ttd { display: flex; justify-content: space-around; gap: 20px; margin-top: 10px; page-break-inside: avoid; text-align: center; }
        .ttd .kolom { flex: 1; }
        .ttd .ruang { height: 70px; }
        .ttd .garis { display: inline-block; min-width: 170px; border-top: 1px solid #111; padding-top: 3px; font-weight: 600; }
        .jejak { margin-top: 20px; font-size: 11px; color: #666; }

        @media (max-width: 1000px) {
            .ruang-kerja { flex-direction: column-reverse; align-items: stretch; }
            .panel-samping { width: auto; position: static; max-height: none; }
            .kertas, .kertas.lebar { width: auto; padding: 14px; overflow-x: auto; }
        }
        @media print {
            body { background: #fff; }
            .bilah, .panel-samping { display: none !important; }
            .ruang-kerja { display: block; padding: 0; }
            .kertas { box-shadow: none; margin: 0; padding: 0; width: auto; max-width: none; }
            .sunting, .sunting:hover, .sunting:focus { outline: none; background: none; }
            .kunci { background: none; padding: 0; }
            .layar-saja { display: none !important; }
        }
    </style>
    @yield('gaya')
</head>
<body>
@php
    $namaKetua = config('koperasi.ketua');
    $namaBendahara = config('koperasi.bendahara');
    $peringatanLayar = $peringatan ?? [];
    $kolomTtd = trim($__env->yieldContent('tanda-tangan')) !== '' ? null : ['Bendahara', 'Ketua'];
    if (! $namaKetua || ! $namaBendahara) {
        $peringatanLayar[] = 'Nama ' . (! $namaKetua && ! $namaBendahara ? 'Ketua dan Bendahara' : (! $namaKetua ? 'Ketua' : 'Bendahara')) . ' belum diisi, jadi di kolom tanda tangan tertulis titik-titik. Isi di Konfigurasi Sistem atau ketik langsung di kertas.';
    }
    $kota = config('koperasi.kota', 'Rajadesa');
@endphp

    <div class="bilah">
        <span class="judul-bilah">Pratinjau &amp; Sunting</span>
        <button type="button" class="tombol utama" id="tombol-cetak">Cetak / Simpan PDF</button>
        @yield('tombol')
        <button type="button" class="tombol" id="tombol-asli">Kembalikan teks asli</button>
        <a class="tombol" href="{{ route('admin.laporan.index') }}">Kembali</a>
    </div>

    <div class="ruang-kerja">
        <div class="kertas @yield('kelas-kertas')" id="kertas">
            <div class="kop">
                @if (file_exists(public_path('images/logo.png')))
                    <img src="{{ asset('images/logo.png') }}" alt="Logo">
                @endif
                <div>
                    <div class="nama">{{ config('koperasi.nama', 'Koperasi Bangkit SMKN 1 Rajadesa') }}</div>
                    <div class="sekolah">{{ config('koperasi.sekolah', 'SMKN 1 Rajadesa') }}</div>
                </div>
            </div>

            @yield('content')

            <div class="kota-tgl sunting" id="kota-tgl">{{ $kota }}, {{ \App\Support\Laporan::tglTeks(now()) }}</div>

            <div id="blok-ttd">
                @if ($kolomTtd === null)
                    @yield('tanda-tangan')
                @else
                    @include('laporan._tanda-tangan', ['kolom' => $kolomTtd])
                @endif
            </div>

            <div class="jejak">Dicetak pada {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->nama_lengkap }}.</div>
        </div>

        <aside class="panel-samping">
            <h4>Cara menyunting</h4>
            <div class="kotak-info">
                Klik teks di kertas yang bergaris putus-putus saat disorot, lalu ketik. Angka dan tabel terkunci supaya tidak salah.
                Perubahan hanya berlaku untuk cetakan ini dan tidak disimpan di database.
            </div>

            @if ($peringatanLayar)
                <h4>Perlu diperhatikan</h4>
                @foreach ($peringatanLayar as $w)
                    <div class="kotak-peringatan"><ul><li>{{ $w }}</li></ul></div>
                @endforeach
                <div class="kecil">Kotak ini tidak ikut tercetak.</div>
            @endif

            <h4>Catatan kaki</h4>
            <div id="daftar-catatan" class="kecil">Tidak ada catatan kaki.</div>

            <h4>Tanda tangan</h4>
            <div id="daftar-ttd" class="kecil">-</div>

            <h4>Kota dan tanggal</h4>
            <input type="text" id="isi-kota-tgl" value="{{ $kota }}, {{ \App\Support\Laporan::tglTeks(now()) }}" aria-label="Kota dan tanggal">
            <label style="margin-top:6px"><input type="checkbox" id="pakai-kota-tgl" checked> Tampilkan baris kota dan tanggal</label>
        </aside>
    </div>

<script>
(function () {
    var kertas = document.getElementById('kertas');

    // Semua teks bertanda .sunting bisa diketik. Tempel (paste) selalu jadi teks biasa.
    kertas.querySelectorAll('.sunting').forEach(function (el) {
        el.setAttribute('contenteditable', 'true');
        el.setAttribute('spellcheck', 'false');
        el.addEventListener('paste', function (e) {
            e.preventDefault();
            var t = (e.clipboardData || window.clipboardData).getData('text/plain').replace(/\r?\n+/g, ' ');
            document.execCommand('insertText', false, t);
        });
        el.addEventListener('keydown', function (e) { if (e.key === 'Enter' && el.dataset.satuBaris !== undefined) e.preventDefault(); });
    });
    kertas.querySelectorAll('.kunci').forEach(function (el) { el.setAttribute('contenteditable', 'false'); });

    // Catatan kaki: tiap paragraf di .catatan bisa dimatikan
    var daftarCatatan = document.getElementById('daftar-catatan');
    var catatan = kertas.querySelectorAll('.catatan p');
    if (catatan.length) {
        daftarCatatan.innerHTML = '';
        catatan.forEach(function (p, i) {
            var lb = document.createElement('label');
            var cb = document.createElement('input');
            cb.type = 'checkbox'; cb.checked = true;
            cb.addEventListener('change', function () {
                p.classList.toggle('tersembunyi', !cb.checked);
                var wadah = p.parentElement;
                wadah.classList.toggle('tersembunyi', !wadah.querySelector('p:not(.tersembunyi)'));
            });
            var ts = document.createElement('span');
            ts.textContent = p.textContent.length > 70 ? p.textContent.slice(0, 70) + '...' : p.textContent;
            lb.appendChild(cb); lb.appendChild(ts);
            daftarCatatan.appendChild(lb);
        });
    }

    // Tanda tangan: tiap kolom bisa disembunyikan
    var daftarTtd = document.getElementById('daftar-ttd');
    var kolomTtd = kertas.querySelectorAll('.ttd .kolom');
    if (kolomTtd.length) {
        daftarTtd.innerHTML = '';
        kolomTtd.forEach(function (k) {
            var lb = document.createElement('label');
            var cb = document.createElement('input');
            cb.type = 'checkbox'; cb.checked = true;
            cb.addEventListener('change', function () { k.classList.toggle('tersembunyi', !cb.checked); });
            var ts = document.createElement('span');
            ts.textContent = (k.querySelector('div') || k).textContent.trim();
            lb.appendChild(cb); lb.appendChild(ts);
            daftarTtd.appendChild(lb);
        });
    }

    // Kota dan tanggal
    var kt = document.getElementById('kota-tgl');
    document.getElementById('isi-kota-tgl').addEventListener('input', function () { kt.textContent = this.value; });
    document.getElementById('pakai-kota-tgl').addEventListener('change', function () { kt.classList.toggle('tersembunyi', !this.checked); });
    kt.addEventListener('input', function () { document.getElementById('isi-kota-tgl').value = kt.textContent; });

    // Catat ke riwayat lalu cetak
    var catat = @json(['jenis' => trim($__env->yieldContent('jenis-log')), 'judul' => trim($__env->yieldContent('title')), 'periode' => trim($__env->yieldContent('periode-log'))]);
    document.getElementById('tombol-cetak').addEventListener('click', function () {
        var data = new FormData();
        data.append('_token', @json(csrf_token()));
        data.append('jenis', catat.jenis);
        data.append('judul', catat.judul);
        data.append('periode', catat.periode);
        data.append('format', 'cetak');
        var selesai = function () { window.print(); };
        if (!catat.jenis) { selesai(); return; }
        fetch(@json(route('admin.laporan.catat')), { method: 'POST', body: data, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(selesai, selesai);
    });

    document.getElementById('tombol-asli').addEventListener('click', function () {
        if (confirm('Semua perubahan teks di halaman ini akan dibuang dan dikembalikan ke teks asli. Lanjutkan?')) location.reload();
    });
})();
</script>
</body>
</html>
