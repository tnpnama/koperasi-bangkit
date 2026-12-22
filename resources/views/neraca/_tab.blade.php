{{-- Tiga halaman dalam satu menu: Neraca, Riwayat Dana, dan Biaya & Pemasukan Lain. Periode yang dipilih ikut terbawa. --}}
@php $periode = request()->only('bulan', 'tahun'); @endphp
<ul class="nav nav-pills mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $aktif === 'neraca' ? 'active' : '' }}" href="{{ route('admin.neraca.index', $periode) }}">
            <i class="bi bi-bar-chart-line"></i> Neraca
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $aktif === 'riwayat' ? 'active' : '' }}" href="{{ route('admin.neraca.riwayat', $periode) }}">
            <i class="bi bi-journal-text"></i> Riwayat Dana
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $aktif === 'dana-lain' ? 'active' : '' }}" href="{{ route('admin.neraca.dana-lain', $periode) }}">
            <i class="bi bi-receipt"></i> Biaya &amp; Pemasukan Lain
        </a>
    </li>
</ul>
