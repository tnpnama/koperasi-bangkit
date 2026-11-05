@extends('layouts.app')

@section('title', 'Pengingat WhatsApp')
@section('subtitle', 'Kirim pengingat tagihan, slip SHU, dan ringkasan ke WhatsApp anggota')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $jenisSemua = \App\Support\Pengingat::JENIS;

    // Kolom tabel per jenis pesan: [judul kolom, kunci data, tebal?]
    $kolom = match ($jenis) {
        'shu'       => [['Simpanan Wajib', 'wajib'], ['Jasa Pinjaman', 'jasa'], ['SHR', 'shr'], ['SHU', 'shu', true]],
        'ringkasan' => [['Pokok', 'pokok'], ['Wajib', 'wajib'], ['SHR', 'shr'], ['Total Simpanan', 'simpanan'], ['Sisa Pinjaman', 'sisa', true]],
        default     => [['Cicilan', 'cicilan'], ['Denda', 'denda'], ['Simpanan Wajib', 'wajib'], ['Total', 'total', true]],
    };

    // Parameter yang dibawa terus saat pindah halaman
    $bawa = array_filter(['jenis' => $jenis, 'tahun' => $jenis === 'shu' ? $tahun : null]);
    $jumlahKolom = count($kolom) + 4;
@endphp
<style>
    .kartu-wa { background: #fff; border: 1px solid var(--garis); border-radius: 14px; padding: 14px 16px; height: 100%; }
    .kartu-wa .label { font-size: 13px; color: #666; }
    .kartu-wa .angka { font-size: 20px; font-weight: 700; }
    .tabel-wa td, .tabel-wa th { font-size: 14px; }
    .tombol-wa { background: #25d366; color: #fff; border: 0; border-radius: 8px; padding: 6px 12px; font-weight: 600; font-size: 13px; }
    .tombol-wa:hover { background: #1fb457; color: #fff; }
    .pesan-lihat { white-space: pre-wrap; background: #f1f8f3; border: 1px solid #cfe8d6; border-radius: 8px; padding: 8px 10px; font-size: 13px; margin-top: 6px; max-width: 420px; }
    .kartu-template { border: 1px solid var(--garis); border-radius: 12px; padding: 12px 14px; background: #fff; cursor: pointer; }
    .kartu-template:hover { border-color: var(--ungu); }
    .kartu-template.dipakai { border-color: var(--ungu); box-shadow: 0 0 0 2px #6d3f8022; }
    .kartu-template .isi { white-space: pre-wrap; font-size: 13px; color: #555; max-height: 120px; overflow: hidden; }
</style>

@if (session('sukses')) <div class="alert alert-success">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

{{-- Pilihan jenis pesan --}}
<ul class="nav nav-pills mb-3">
    @foreach ($jenisSemua as $kode => $nama)
        <li class="nav-item">
            <a class="nav-link {{ $kode === $jenis ? 'active' : '' }}" href="{{ route('admin.pengingat.index', ['jenis' => $kode]) }}">{{ $nama }}</a>
        </li>
    @endforeach
</ul>

<div class="alert alert-info py-2">
    <i class="bi bi-info-circle"></i>
    Sistem tidak mengirim pesan sendiri. Tombol <strong>Kirim WhatsApp</strong> membuka WhatsApp dengan nomor dan pesan yang sudah terisi.
    Pesan baru terkirim setelah Anda menekan tombol kirim di WhatsApp. Dengan begitu data tiap anggota hanya sampai ke anggota itu sendiri.
</div>

{{-- Ringkasan dan pilihan khusus tiap jenis --}}
@if ($jenis === 'pengingat')
    @php
        $terlambat = count(array_filter($semua, fn ($d) => $d['terlambat']));
    @endphp
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><div class="kartu-wa"><div class="label">Perlu diingatkan ({{ $bulanTeks }})</div><div class="angka">{{ count($semua) }} anggota</div></div></div>
        <div class="col-6 col-lg-3"><div class="kartu-wa"><div class="label">Sudah lewat jatuh tempo</div><div class="angka" style="color:#c0392b">{{ $terlambat }} anggota</div></div></div>
        <div class="col-12 col-lg-6"><div class="kartu-wa"><div class="label">Total tagihan yang belum masuk</div><div class="angka">{{ $rp(array_sum(array_column($semua, 'total'))) }}</div></div></div>
    </div>
@elseif ($jenis === 'shu')
    <form method="GET" action="{{ route('admin.pengingat.index') }}" class="d-flex align-items-end gap-2 mb-3">
        <input type="hidden" name="jenis" value="shu">
        <div>
            <label class="form-label fw-semibold mb-1" for="tahun">Tahun SHU</label>
            <select name="tahun" id="tahun" class="form-select" onchange="this.form.submit()">
                @foreach ($daftarTahun as $t)
                    <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
    </form>

    @if (! $shuTersimpan)
        <div class="alert alert-warning">
            Hasil SHU tahun {{ $tahun }} belum disimpan, jadi belum ada slip yang bisa dikirim.
            Buka <a href="{{ route('admin.shu.index', ['tahun' => $tahun]) }}">Hitung SHU</a>, lalu simpan dan kunci hasilnya dulu.
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6"><div class="kartu-wa"><div class="label">Penerima SHU {{ $tahun }}</div><div class="angka">{{ count($semua) }} anggota</div></div></div>
        <div class="col-6"><div class="kartu-wa"><div class="label">Total SHU dibagikan</div><div class="angka">{{ $rp(array_sum(array_column($semua, 'shu'))) }}</div></div></div>
    </div>
@else
    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-4"><div class="kartu-wa"><div class="label">Anggota di daftar</div><div class="angka">{{ count($semua) }} anggota</div></div></div>
        <div class="col-6 col-lg-4"><div class="kartu-wa"><div class="label">Total simpanan</div><div class="angka">{{ $rp(array_sum(array_column($semua, 'simpanan'))) }}</div></div></div>
        <div class="col-6 col-lg-4"><div class="kartu-wa"><div class="label">Total sisa pinjaman</div><div class="angka">{{ $rp(array_sum(array_column($semua, 'sisa'))) }}</div></div></div>
    </div>
@endif

{{-- Daftar --}}
<div class="panel-dash mb-3" style="height:auto">
    <div class="judul">
        <span>Daftar Anggota</span>
        <form method="GET" action="{{ route('admin.pengingat.index') }}" class="d-flex align-items-center gap-2">
            @foreach ($bawa as $k => $v) <input type="hidden" name="{{ $k }}" value="{{ $v }}"> @endforeach
            @if ($dipakai) <input type="hidden" name="template" value="{{ $dipakai->id }}"> @endif
            <div class="input-group input-group-sm" style="width:260px">
                <input type="search" name="cari" value="{{ $cari }}" class="form-control" placeholder="Cari nama atau No. HP..." autocomplete="off">
                <button type="submit" class="btn btn-outline-secondary" title="Cari"><i class="bi bi-search"></i></button>
            </div>
            @if ($cari !== '')
                <a href="{{ route('admin.pengingat.index', $bawa + ($dipakai ? ['template' => $dipakai->id] : [])) }}" class="btn btn-sm btn-outline-dark">Reset</a>
            @endif
        </form>
    </div>
    <div class="px-3 pb-2 small text-muted">
        @if ($dipakai)
            Pesan memakai template <strong>{{ $dipakai->nama }}</strong>. Untuk menggantinya, klik template lain di bagian Template Pesan.
        @endif
        @if ($cari !== '')
            Menampilkan {{ count($daftar) }} dari {{ count($semua) }} anggota.
        @endif
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 tabel-wa">
            <thead class="table-light">
                <tr>
                    <th style="width:50px">No</th>
                    <th>Nama</th>
                    @foreach ($kolom as $k) <th class="text-end">{{ $k[0] }}</th> @endforeach
                    <th>Terakhir Dikirim</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftar as $i => $d)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            {{ $d['nama'] }}
                            @if ($jenis === 'pengingat' && $d['terlambat']) <span class="badge text-bg-danger">Terlambat</span> @endif
                            <div class="text-muted small">{{ $d['no_hp'] }}</div>
                        </td>
                        @foreach ($kolom as $k)
                            <td class="text-end {{ ! empty($k[2]) ? 'fw-bold' : '' }}">{{ $rp($d[$k[1]]) }}</td>
                        @endforeach
                        <td class="small">
                            @if (isset($terakhir[$d['user_id']]))
                                {{ $terakhir[$d['user_id']]->format('d/m/Y H:i') }}
                            @else
                                <span class="text-muted">Belum pernah</span>
                            @endif
                        </td>
                        <td>
                            @if (! $dipakai)
                                <span class="text-muted small">Buat template dulu</span>
                            @elseif (! $d['nomor_wa'])
                                <span class="text-danger small">No. HP tidak valid</span>
                            @else
                                <form method="POST" action="{{ route('admin.pengingat.kirim') }}" target="_blank">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $d['user_id'] }}">
                                    <input type="hidden" name="template_id" value="{{ $dipakai->id }}">
                                    <input type="hidden" name="jenis" value="{{ $jenis }}">
                                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                                    <button type="submit" class="tombol-wa"><i class="bi bi-whatsapp"></i> Kirim WhatsApp</button>
                                </form>
                            @endif
                            @if ($dipakai)
                                <details class="mt-1">
                                    <summary class="small text-muted" style="cursor:pointer">Lihat pesan</summary>
                                    <div class="pesan-lihat">{{ $d['pesan'] }}</div>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $jumlahKolom }}" class="text-center text-muted py-4">
                        @if ($cari !== '')
                            Tidak ada anggota yang cocok dengan "{{ $cari }}".
                        @elseif ($jenis === 'pengingat')
                            Tidak ada anggota yang perlu diingatkan untuk {{ $bulanTeks }}.
                        @elseif ($jenis === 'shu')
                            Belum ada hasil SHU tersimpan untuk tahun {{ $tahun }}.
                        @else
                            Belum ada data simpanan atau pinjaman anggota.
                        @endif
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="form-text mb-4">
    @if ($jenis === 'pengingat')
        Yang masuk daftar: anggota aktif dengan cicilan pinjaman yang jatuh tempo sampai akhir bulan ini atau sudah terlambat (beserta dendanya),
        dan anggota yang Simpanan Wajib bulan ini dicatat "belum" di Input Simpanan Bulanan.
    @elseif ($jenis === 'shu')
        Slip SHU diambil dari hasil yang sudah disimpan dan dikunci di Hitung SHU, jadi angkanya selalu sama dengan hasil resmi.
    @else
        Saldo simpanan dan sisa pinjaman dihitung per hari ini untuk semua anggota aktif yang punya simpanan atau pinjaman.
    @endif
</div>

{{-- Template --}}
<div class="panel-aksi mb-3" id="template-pesan">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <div class="judul mb-0">Template Pesan: {{ $jenisSemua[$jenis] }}</div>
        <a href="{{ route('admin.pengingat.template.baru', ['jenis' => $jenis]) }}" class="tb tb-ungu"><i class="bi bi-plus-lg"></i> Template Baru</a>
    </div>
    <div class="form-text mb-2">Klik salah satu template untuk memakainya.</div>
    <div class="row g-3">
        @foreach ($templates as $t)
            <div class="col-md-6 col-xl-4">
                <div class="kartu-template h-100 {{ $dipakai && $t->id === $dipakai->id ? 'dipakai' : '' }}"
                     role="button" tabindex="0"
                     data-pilih="{{ route('admin.pengingat.index', array_filter($bawa + ['template' => $t->id, 'cari' => $cari])) }}#template-pesan">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <strong>{{ $t->nama }}</strong>
                        @if ($dipakai && $t->id === $dipakai->id) <span class="badge text-bg-success">Dipakai</span> @endif
                    </div>
                    <div class="isi my-2">{{ $t->isi }}</div>
                    <div class="text-muted small mb-2">
                        Dibuat oleh {{ $t->dibuat_oleh_nama }}@if ($t->diubah_oleh_nama), terakhir diubah oleh {{ $t->diubah_oleh_nama }}@endif
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('admin.pengingat.template.edit', $t) }}" class="btn btn-sm btn-outline-dark">Edit</a>
                        <form method="POST" action="{{ route('admin.pengingat.template.hapus', $t) }}"
                              onsubmit="return confirm('Hapus template &quot;{{ addslashes($t->nama) }}&quot;?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<script>
    // Klik kartu template = pilih template itu. Tombol Edit dan Hapus tetap bekerja sendiri.
    document.querySelectorAll('[data-pilih]').forEach(function (kartu) {
        function pilih() { window.location.href = kartu.dataset.pilih; }
        kartu.addEventListener('click', function (e) {
            if (e.target.closest('a, button, form')) return;
            pilih();
        });
        kartu.addEventListener('keydown', function (e) {
            if ((e.key === 'Enter' || e.key === ' ') && e.target === kartu) { e.preventDefault(); pilih(); }
        });
    });
</script>

{{-- Riwayat --}}
<div class="panel-dash mb-3" style="height:auto">
    <div class="judul"><span>Riwayat Pengiriman (15 terakhir)</span></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 tabel-wa">
            <thead class="table-light">
                <tr><th>Waktu</th><th>Anggota</th><th>Jenis</th><th>Template</th><th>Dibuka oleh</th></tr>
            </thead>
            <tbody>
                @forelse ($riwayat as $r)
                    <tr>
                        <td>{{ $r->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $r->nama_anggota }}</td>
                        <td>{{ $jenisSemua[$r->jenis] ?? $r->jenis }}</td>
                        <td>{{ $r->template_nama }}</td>
                        <td>{{ $r->dikirim_oleh_nama }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pengiriman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="form-text px-3 pb-3">Riwayat mencatat saat tombol Kirim WhatsApp ditekan. Sistem tidak bisa memastikan pesannya benar-benar terkirim di WhatsApp.</div>
</div>
@endsection