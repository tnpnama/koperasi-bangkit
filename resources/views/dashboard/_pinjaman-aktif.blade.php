<div class="panel-dash mb-3">
    <div class="judul"><span>Pinjaman Aktif</span><a href="{{ route('anggota.pengajuan.index') }}">Detail →</a></div>
    <div class="isi">
        @forelse ($pinjamanAktif ?? [] as $pj)
                @php
                    $persen = $pj->persenLunas();
                    $berikut = $pj->cicilanBerikutnya();
                    $telat = $pj->statusTampil() === 'terlambat';
                    $bulanan = $pj->jenis === 'bulanan';
                @endphp
                <div class="py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="fw-semibold">
                            Pinjaman {{ $pj->labelJenis() }} — Rp {{ number_format($pj->nominal, 0, ',', '.') }}
                            <span class="pill {{ $telat ? 'pill-telat' : 'pill-biru' }} ms-1">{{ $telat ? 'Terlambat' : 'Aktif' }}</span>
                        </div>
                        <div class="small text-muted">Sisa tagihan: <strong>Rp {{ number_format($pj->sisaTagihan(), 0, ',', '.') }}</strong></div>
                    </div>

                    <div class="progress my-2" style="height:8px">
                        <div class="progress-bar" style="width: {{ $persen }}%; background: var(--hijau)"></div>
                    </div>

                    <div class="small text-muted d-flex justify-content-between flex-wrap gap-2">
                        <span>
                            @if ($bulanan)
                                {{ $persen }}% terbayar • cicilan {{ $pj->cicilanLunas() }} dari {{ $pj->tenor }} bulan
                            @else
                                {{ $persen }}% terbayar • boleh dibayar kapan saja
                            @endif
                        </span>
                        @if ($berikut)
                            <span class="{{ $telat ? 'text-danger fw-semibold' : '' }}">
                                {{ $bulanan ? 'Cicilan berikutnya' : 'Batas pelunasan' }}:
                                Rp {{ number_format(max($berikut->jumlah - $berikut->dibayar, 0), 0, ',', '.') }}
                                • {{ $berikut->jatuh_tempo->format('d/m/Y') }}
                            </span>
                        @endif
                    </div>
                </div>
        @empty
            <div class="kosong">
                <i class="bi bi-wallet2"></i>
                Anda belum memiliki pinjaman aktif.
            </div>
        @endforelse
    </div>
</div>
