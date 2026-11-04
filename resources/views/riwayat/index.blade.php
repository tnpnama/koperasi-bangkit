@extends('layouts.app')

@section('title', 'Riwayat')
@section('subtitle', 'Catatan simpanan dan pinjaman Anda')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $labelJenis = config('koperasi.jenis_singkat');
@endphp
<style>
    .panel-dash { height: auto; }
    .kosong { text-align: center; color: #777; padding: 24px 8px; }
    .kosong .bi { font-size: 2rem; display: block; color: #bbb; margin-bottom: 4px; }
</style>

{{-- Pilihan: Simpanan atau Pinjaman (tidak digabung) --}}
<ul class="nav nav-pills mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $tampil === 'simpanan' ? 'active' : '' }}"
           href="{{ route('anggota.riwayat.index', ['tampil' => 'simpanan']) }}"><i class="bi bi-wallet2"></i> Riwayat Simpanan</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tampil === 'pinjaman' ? 'active' : '' }}"
           href="{{ route('anggota.riwayat.index', ['tampil' => 'pinjaman']) }}"><i class="bi bi-cash-stack"></i> Riwayat Pinjaman</a>
    </li>
</ul>

@if ($tampil === 'simpanan')

    <div class="panel-dash mb-3 p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="small text-muted">Total simpanan saat ini</div>
                <div class="fs-4 fw-bold">{{ $rp($saldo['total']) }}</div>
            </div>
            <form method="GET" class="d-flex gap-2 align-items-center">
                <input type="hidden" name="tampil" value="simpanan">
                <select name="jenis" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua jenis simpanan</option>
                    @foreach (\App\Support\Simpanan::JENIS as $j)
                        <option value="{{ $j }}" @selected($jenis === $j)>{{ $labelJenis[$j] }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="panel-dash">
        <div class="table-responsive">
            <table class="table tabel-dash">
                <thead><tr><th>Waktu</th><th>Keterangan</th><th>Jenis</th><th class="text-end">Jumlah</th></tr></thead>
                <tbody>
                    @forelse ($daftar as $r)
                        <tr>
                            <td class="text-nowrap">{{ $r['waktu'] }}</td>
                            <td>
                                {{ $r['tipe'] }}
                                @if ($r['ket']) <div class="small text-muted">{{ $r['ket'] }}</div> @endif
                            </td>
                            <td>{{ $r['jenis'] }}</td>
                            <td class="text-end fw-bold {{ $r['tanda'] === '-' ? 'text-danger' : ($r['tanda'] === '+' ? 'text-success' : 'text-muted') }}">
                                {{ $r['tanda'] }}{{ $rp($r['nominal']) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="kosong"><i class="bi bi-receipt"></i> Belum ada catatan simpanan.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($daftar->hasPages())
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3">
                <small class="text-muted">Menampilkan {{ $daftar->firstItem() }}–{{ $daftar->lastItem() }} dari {{ $daftar->total() }} catatan</small>
                {{ $daftar->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>

@else

    @forelse ($pinjaman as $p)
        @php
            $status = $p->statusTampil();
            $pill = ['aktif' => 'pill-biru', 'terlambat' => 'pill-telat', 'lunas' => 'pill-lunas'][$status];
            $nama = ['aktif' => 'Aktif', 'terlambat' => 'Terlambat', 'lunas' => 'Lunas'][$status];
            $persen = $p->persenLunas();
            $r = $ringkasan[$p->id] ?? null;
            $bulanan = $p->jenis === 'bulanan';
        @endphp
        <div class="panel-dash mb-3">
            <div class="p-3">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-bold">Pinjaman {{ $p->labelJenis() }} — {{ $rp($p->nominal) }}
                            <span class="pill {{ $pill }} ms-1">{{ $nama }}</span>
                        </div>
                        <div class="small text-muted">
                            Cair {{ $p->tanggal_cair->format('d/m/Y') }}
                            • {{ $bulanan ? 'cicilan ' . $p->tenor . ' bulan' : 'batas pelunasan ' . $p->tenor . ' bulan' }}
                            @if ($p->tanggal_lunas) • lunas {{ $p->tanggal_lunas->format('d/m/Y') }} @endif
                        </div>
                    </div>
                    <div class="text-end small">
                        <div>Total tagihan: <strong>{{ $rp($p->total_bayar) }}</strong></div>
                        <div>Sisa: <strong>{{ $rp($p->sisaTagihan()) }}</strong></div>
                    </div>
                </div>

                <div class="progress my-2" style="height:8px">
                    <div class="progress-bar" style="width: {{ $persen }}%; background: var(--hijau)"></div>
                </div>
                <div class="small text-muted d-flex justify-content-between flex-wrap gap-2">
                    <span>{{ $persen }}% terbayar @if ($bulanan) • cicilan {{ $p->cicilanLunas() }} dari {{ $p->tenor }} @endif</span>
                    @if ($r && $r['denda'] > 0)
                        <span class="text-danger fw-semibold">Denda berjalan {{ $rp($r['denda']) }}</span>
                    @endif
                </div>

                <button class="btn btn-outline-dark btn-sm mt-2" type="button" data-bs-toggle="collapse" data-bs-target="#rinci{{ $p->id }}">
                    <i class="bi bi-list-ul"></i> Lihat jadwal dan pembayaran
                </button>
            </div>

            <div class="collapse" id="rinci{{ $p->id }}">
                <div class="px-3 pb-3">
                    <div class="fw-semibold mb-1">{{ $bulanan ? 'Jadwal Cicilan' : 'Tagihan Pelunasan' }}</div>
                    <div class="table-responsive">
                        <table class="table tabel-dash">
                            <thead><tr><th>{{ $bulanan ? 'Ke' : 'Tagihan' }}</th><th>Jatuh Tempo</th><th>Tagihan</th><th>Dibayar</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach ($p->cicilan->sortBy('ke') as $c)
                                    <tr>
                                        <td>{{ $bulanan ? $c->ke : 'Pelunasan' }}</td>
                                        <td>{{ $c->jatuh_tempo->format('d/m/Y') }}</td>
                                        <td>{{ $rp($c->jumlah) }}</td>
                                        <td>{{ $rp($c->dibayar) }}</td>
                                        <td>
                                            @if ($c->dibayar >= $c->jumlah)
                                                <span class="pill pill-lunas">Lunas</span>
                                            @elseif ($c->jatuh_tempo->lt(today()))
                                                <span class="pill pill-telat">Terlambat</span>
                                            @elseif ($c->dibayar > 0)
                                                <span class="pill pill-biru">Sebagian</span>
                                            @else
                                                <span class="pill pill-belum">Belum jatuh tempo</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="fw-semibold mt-3 mb-1">Pembayaran</div>
                    <div class="table-responsive">
                        <table class="table tabel-dash">
                            <thead><tr><th>Tanggal</th><th>Jumlah</th><th>Untuk Cicilan</th><th>Untuk Denda</th><th>Cara</th></tr></thead>
                            <tbody>
                                @forelse ($p->pembayaran->sortByDesc('tanggal') as $b)
                                    <tr>
                                        <td>{{ $b->tanggal->format('d/m/Y') }}</td>
                                        <td class="fw-semibold">{{ $rp($b->jumlah) }}</td>
                                        <td>{{ $rp($b->untuk_tagihan) }}</td>
                                        <td>{{ $b->untuk_denda > 0 ? $rp($b->untuk_denda) : '-' }}</td>
                                        <td>{{ \App\Support\Penagihan::SUMBER[$b->sumber] ?? $b->sumber }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pembayaran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="panel-dash">
            <div class="kosong"><i class="bi bi-cash-stack"></i> Anda belum pernah mendapat pinjaman.</div>
        </div>
    @endforelse

    <div class="small text-muted">
        Pengajuan yang masih diproses atau ditolak ada di menu
        <a href="{{ route('anggota.pengajuan.index') }}">Pengajuan Saya</a>.
    </div>

@endif
@endsection
