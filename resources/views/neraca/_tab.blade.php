{{-- Dua halaman dalam satu menu: Neraca dan Riwayat Dana. Periode yang dipilih ikut terbawa. --}}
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
</ul>