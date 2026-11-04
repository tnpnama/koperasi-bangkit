@extends('layouts.app')

@section('title', 'Dashboard Anggota')
@section('subtitle', 'Selamat datang, ' . auth()->user()->nama_lengkap)

@section('content')
<style>
    .kartu-total { background: linear-gradient(135deg, var(--ungu), var(--nila)); color: #fff; border-radius: 16px; padding: 20px 22px; }
    .kartu-total .label { opacity: .9; font-size: 15px; }
    .kartu-total .angka { font-size: 2.4rem; font-weight: 800; line-height: 1.2; }
    .kartu-total .chip { display: inline-block; background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.35); border-radius: 8px; padding: 3px 12px; font-size: 13px; margin: 8px 6px 0 0; }

    .tile { background: #fff; border: 1px solid var(--garis); border-radius: 16px; padding: 16px 8px; text-align: center; text-decoration: none; color: #111; display: block; height: 100%; }
    .tile:hover { box-shadow: 0 3px 10px rgba(0,0,0,.12); color: #111; }
    .tile .bi { font-size: 1.9rem; display: block; margin-bottom: 4px; color: var(--c); }
    .tile span { font-size: 14px; font-weight: 600; }

    .isi { padding: 8px 16px 20px; }
    .panel-dash { height: auto; }
    .kosong { text-align: center; color: #777; padding: 18px 8px; }
    .kosong .bi { font-size: 2rem; display: block; color: #bbb; margin-bottom: 4px; }
</style>

<div class="info-tanggal mb-3">
    <i class="bi bi-calendar3"></i> {{ $tanggal }}
</div>

@if ($tagihan['total'] > 0)
    <div class="alert {{ $adaTelat ? 'alert-danger' : 'alert-warning' }} d-flex gap-2 align-items-start">
        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
        <div>
            <strong>{{ $adaTelat ? 'Ada cicilan pinjaman yang terlambat.' : 'Ada cicilan pinjaman yang perlu dibayar bulan ini.' }}</strong>
            Total Rp {{ number_format($tagihan['total'], 0, ',', '.') }}
            (cicilan Rp {{ number_format($tagihan['pokok'] + $tagihan['jasa'], 0, ',', '.') }}@if ($tagihan['denda'] > 0) + denda Rp {{ number_format($tagihan['denda'], 0, ',', '.') }}@endif).
            Rinciannya ada di panel Pinjaman Aktif di bawah.
        </div>
    </div>
@endif

<div class="row g-3">

    {{-- ===== Kolom kiri ===== --}}
    <div class="col-lg-7">

        <div class="kartu-total mb-3">
            <div class="label">Total Simpanan Saya</div>
            <div class="angka">Rp {{ number_format($simpanan['total'], 0, ',', '.') }}</div>
            <div>
                <span class="chip">Pokok: Rp {{ number_format($simpanan['pokok'], 0, ',', '.') }}</span>
                <span class="chip">Wajib: Rp {{ number_format($simpanan['wajib'], 0, ',', '.') }}</span>
                <span class="chip">SHR: Rp {{ number_format($simpanan['shr'], 0, ',', '.') }}</span>
                <span class="chip">Lainnya: Rp {{ number_format($simpanan['lainnya'], 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <a href="{{ route('anggota.ajukan.index') }}" class="tile" style="--c: var(--ungu)">
                    <i class="bi bi-journal-plus"></i><span>Ajukan Pinjaman</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('anggota.simulasi.index') }}" class="tile" style="--c: var(--biru)">
                    <i class="bi bi-calculator"></i><span>Simulasi</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('anggota.riwayat.index') }}" class="tile" style="--c: var(--oranye)">
                    <i class="bi bi-clock-history"></i><span>Riwayat</span>
                </a>
            </div>
            <div class="col-6 col-md-3">
                <a href="{{ route('anggota.profil.index') }}" class="tile" style="--c: var(--nila)">
                    <i class="bi bi-person-circle"></i><span>Profil</span>
                </a>
            </div>
        </div>

        @include('dashboard._pinjaman-aktif')
    </div>

    {{-- ===== Kolom kanan ===== --}}
    <div class="col-lg-5">

        <div class="panel-dash mb-3">
            <div class="judul">
                <span>Status Pengajuan Terakhir</span>
                <a href="{{ route('anggota.pengajuan.index') }}">Detail →</a>
            </div>
            <div class="isi">
                @forelse ($pengajuan as $p)
                    @php
                        $posisi = \App\Support\Pinjaman::posisiAntrean($p);
                        $keterangan = match ($p->status) {
                            'menunggu_review'      => 'Menunggu ditinjau pengurus.',
                            'antrean'              => 'Dana koperasi belum cukup, Anda menunggu giliran.',
                            'disetujui_admin'      => 'Disetujui pengurus, menunggu persetujuan Ketua.',
                            'disetujui_superadmin' => 'Disetujui, menunggu pencairan dana.',
                            'ditolak'              => 'Ditolak' . ($p->alasanTolak() ? ': ' . $p->alasanTolak() : '.'),
                            default                => '',
                        };
                    @endphp
                    <div class="d-flex justify-content-between align-items-center gap-3 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                        <div>
                            <div class="fw-semibold">
                                Pinjaman {{ $p->labelJenis() }}
                                <span class="pill {{ $p->kelasPill() }} ms-1">{{ $p->labelStatus() }}</span>
                            </div>
                            <div class="small text-muted">
                                Rp {{ number_format($p->nominal, 0, ',', '.') }} — {{ $keterangan }}
                            </div>
                        </div>

                        @if ($posisi)
                            <div class="text-center flex-shrink-0 border rounded px-3 py-1" style="border-color: var(--ungu) !important;">
                                <div class="small text-muted">Nomor Urut</div>
                                <div class="fs-3 fw-bold" style="color: var(--ungu); line-height:1.1">{{ $posisi }}</div>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="kosong">
                        <i class="bi bi-hourglass-split"></i>
                        Belum ada pengajuan pinjaman.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="panel-dash">
            <div class="judul"><span>Riwayat Terbaru</span><a href="{{ route('anggota.riwayat.index') }}">Lihat Semua →</a></div>
            <div class="isi">
                @forelse ($riwayat as $r)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <div class="fw-semibold">{{ $r['judul'] }}</div>
                            <small class="text-muted">{{ $r['waktu'] }}</small>
                        </div>
                        <div class="fw-bold {{ $r['tanda'] === '-' ? 'text-danger' : 'text-success' }}">
                            {{ $r['tanda'] }}Rp {{ number_format($r['nominal'], 0, ',', '.') }}
                        </div>
                    </div>
                @empty
                    <div class="kosong">
                        <i class="bi bi-receipt"></i>
                        Belum ada transaksi.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection