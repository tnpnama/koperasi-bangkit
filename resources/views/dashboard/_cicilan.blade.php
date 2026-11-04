<thead><tr><th>Nama</th><th>Jatuh Tempo</th><th>Sisa</th><th>Status</th></tr></thead>
<tbody>
    @forelse ($daftarCicilan as $c)
        @php
            $sisa = max($c->jumlah - $c->dibayar, 0);
            $telat = $sisa > 0 && $c->jatuh_tempo->lt(today());
        @endphp
        <tr>
            <td><a href="{{ route('admin.pinjaman.show', $c->pinjaman_id) }}" class="text-decoration-none">{{ $c->pinjaman->nama_anggota }}</a></td>
            <td>{{ $c->jatuh_tempo->format('d/m/Y') }}</td>
            <td>{{ $rp($sisa) }}</td>
            <td>
                @if ($sisa === 0)
                    <span class="pill pill-lunas">Lunas</span>
                @elseif ($telat)
                    <span class="pill pill-telat">Terlambat</span>
                @else
                    <span class="pill pill-belum">Belum Bayar</span>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada cicilan jatuh tempo.</td></tr>
    @endforelse
</tbody>
