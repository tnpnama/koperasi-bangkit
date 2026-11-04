@extends('layouts.app')

@section('title', 'Pengajuan Saya')
@section('subtitle', 'Pantau status pengajuan pinjaman Anda')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp
<style>
    .info-baris { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; border-bottom: 1px solid #eee; font-size: 14px; }
    .info-baris:last-of-type { border-bottom: 0; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

<div class="mb-3 d-flex flex-wrap gap-2">
    <a href="{{ route('anggota.ajukan.index') }}" class="tb tb-ungu"><i class="bi bi-journal-plus"></i> Ajukan Pinjaman Baru</a>
    <a href="{{ route('anggota.simulasi.index') }}" class="btn btn-outline-dark">Simulasi</a>
</div>

@forelse ($daftar as $p)
    @php
        $posisi = \App\Support\Pinjaman::posisiAntrean($p);
        $info = match ($p->status) {
            'menunggu_review'      => ['alert-warning', 'Pengajuan Anda sudah masuk dan menunggu ditinjau pengurus.'],
            'antrean'              => ['alert-info', 'Dana koperasi belum mencukupi. Anda berada di antrean ke-' . ($posisi ?? '?') . '.'],
            'disetujui_admin'      => ['alert-info', 'Sudah disetujui pengurus, sekarang menunggu persetujuan Ketua (SuperAdmin).'],
            'disetujui_superadmin' => ['alert-success', 'Pengajuan disetujui. Menunggu pencairan dana.'],
            'cair'                 => ['alert-success', 'Dana sudah dicairkan.'],
            'ditolak'              => ['alert-danger', 'Pengajuan ditolak.' . ($p->catatan_admin ? ' Alasan: ' . $p->catatan_admin : '')],
            default                => null,
        };
    @endphp

    <div class="panel-dash mb-3" style="height:auto">
        <div class="judul">
            <span>Pinjaman {{ $p->labelJenis() }} — {{ $rp($p->nominal) }}</span>
            <span class="pill {{ $p->kelasPill() }}">{{ $p->labelStatus() }}</span>
        </div>

        <div class="px-3 pb-3">
            @if ($info)
                <div class="alert {{ $info[0] }} py-2 small">{{ $info[1] }}</div>
            @endif

            @if ($p->catatan_admin && $p->status !== 'ditolak')
                <div class="small text-muted mb-2">Catatan pengurus: {{ $p->catatan_admin }}</div>
            @endif

            <div class="info-baris"><span>Tanggal pengajuan</span><strong>{{ $p->created_at->format('d/m/Y') }}</strong></div>
            <div class="info-baris">
                <span>{{ $p->jenis === 'bulanan' ? 'Lama cicilan' : 'Batas pelunasan' }}</span>
                <strong>{{ $p->tenor }} bulan</strong>
            </div>
            <div class="info-baris"><span>Jasa</span><strong>{{ $rp($p->jasa_total) }}</strong></div>
            <div class="info-baris"><span>Total yang dibayar</span><strong>{{ $rp($p->total_bayar) }}</strong></div>
            <div class="info-baris">
                <span>Cicilan per bulan</span>
                <strong>{{ $p->jenis === 'bulanan' ? $rp($p->cicilan_per_bulan) : 'Bebas, kapan saja' }}</strong>
            </div>
            @if ($p->keterangan)
                <div class="info-baris"><span>Keperluan</span><strong>{{ $p->keterangan }}</strong></div>
            @endif

            <details class="mt-2">
                <summary class="small text-muted" style="cursor:pointer">Riwayat proses</summary>
                @foreach ($p->riwayat as $r)
                    <div class="small py-1 border-bottom">
                        {{ $r->created_at->format('d/m/Y H:i') }} — <strong>{{ $r->aksi }}</strong> ({{ $r->oleh_nama }})
                        @if ($r->keterangan) <div class="text-muted">{{ $r->keterangan }}</div> @endif
                    </div>
                @endforeach
            </details>

            @if (in_array($p->status, ['menunggu_review', 'antrean'], true))
                <form method="POST" action="{{ route('anggota.pengajuan.batal', $p) }}" class="mt-3"
                      onsubmit="return confirm('Batalkan pengajuan ini?')">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan Pengajuan</button>
                </form>
            @endif
        </div>
    </div>
@empty
    <div class="panel-dash" style="height:auto">
        <div class="isi text-center text-muted py-5">
            <i class="bi bi-inbox" style="font-size:2rem"></i>
            <div class="mt-2">Anda belum pernah mengajukan pinjaman.</div>
        </div>
    </div>
@endforelse
@endsection