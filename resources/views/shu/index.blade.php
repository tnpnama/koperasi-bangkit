@extends('layouts.app')

@section('title', 'Hitung SHU')
@section('subtitle', 'Sisa Hasil Usaha per anggota, dihitung setahun sekali')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp
<style>
    .kartu-shu { background: #fff; border: 1px solid var(--garis); border-radius: 14px; padding: 14px 16px; height: 100%; }
    .kartu-shu .label { font-size: 13px; color: #666; }
    .kartu-shu .angka { font-size: 20px; font-weight: 700; }
    .tabel-shu th { font-size: 13px; white-space: nowrap; }
    .tabel-shu td { font-size: 14px; }
</style>

@if (session('sukses')) <div class="alert alert-success">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

{{-- Pilih tahun --}}
<form method="GET" action="{{ route('admin.shu.index') }}" class="d-flex flex-wrap align-items-end gap-2 mb-3">
    <div>
        <label class="form-label fw-semibold mb-1" for="tahun">Tahun</label>
        <select name="tahun" id="tahun" class="form-select" onchange="this.form.submit()">
            @foreach ($daftarTahun as $t)
                <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
            @endforeach
        </select>
    </div>
    <noscript><button class="btn btn-outline-dark">Tampilkan</button></noscript>
</form>

{{-- Status --}}
@if ($terkunci)
    <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <i class="bi bi-lock-fill"></i>
            <strong>Hasil resmi SHU {{ $tahun }}, sudah tersimpan dan terkunci.</strong>
            Dihitung oleh {{ $info->dihitung_oleh }} pada {{ $info->created_at->format('d/m/Y H:i') }}.
        </div>
        @if (auth()->user()->isSuperadmin())
            <form method="POST" action="{{ route('admin.shu.buka', $tahun) }}"
                  onsubmit="return confirm('Hapus hasil SHU {{ $tahun }} yang sudah tersimpan? Hasilnya akan dihitung ulang dari data terbaru dan perlu disimpan lagi.');">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-unlock"></i> Buka Kunci</button>
            </form>
        @endif
    </div>
@else
    <div class="alert alert-warning">
        <i class="bi bi-calculator"></i>
        <strong>Ini hasil hitungan sementara.</strong> Belum disimpan, dan angkanya ikut berubah kalau ada catatan baru.
        @if ($tahunBerjalan)
            Tahun {{ $tahun }} juga belum selesai, jadi simpan hasilnya setelah semua setoran dan pembayaran tahun ini tercatat.
        @endif
    </div>
@endif

{{-- Ringkasan --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-lg"><div class="kartu-shu"><div class="label">Penerima SHU</div><div class="angka">{{ $total['anggota'] }} anggota</div></div></div>
    <div class="col-6 col-lg"><div class="kartu-shu"><div class="label">Simpanan Wajib {{ $tahun }}</div><div class="angka">{{ $rp($total['wajib']) }}</div></div></div>
    <div class="col-6 col-lg"><div class="kartu-shu"><div class="label">Jasa Pinjaman {{ $tahun }}</div><div class="angka">{{ $rp($total['jasa']) }}</div></div></div>
    <div class="col-6 col-lg"><div class="kartu-shu"><div class="label">SHR {{ $tahun }}</div><div class="angka">{{ $rp($total['shr']) }}</div></div></div>
    <div class="col-12 col-lg"><div class="kartu-shu" style="border-color: var(--ungu)"><div class="label">Total SHU dibagikan</div><div class="angka" style="color: var(--ungu)">{{ $rp($total['shu']) }}</div></div></div>
</div>

{{-- Tabel --}}
<div class="panel-dash mb-3" style="height:auto">
    <div class="judul"><span>SHU per Anggota, Tahun {{ $tahun }}</span></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 tabel-shu">
            <thead class="table-light">
                <tr>
                    <th style="width:50px">No</th>
                    <th>Nama</th>
                    <th class="text-end">Simpanan Wajib</th>
                    <th class="text-end">Jasa Pinjaman</th>
                    <th class="text-end">SHR</th>
                    <th class="text-end">SHU Diterima</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($baris as $i => $b)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            {{ $b['nama'] }}
                            @if ($b['status'] !== 'aktif') <span class="badge text-bg-secondary">Nonaktif</span> @endif
                        </td>
                        <td class="text-end">{{ $rp($b['wajib']) }}</td>
                        <td class="text-end">{{ $rp($b['jasa']) }}</td>
                        <td class="text-end">{{ $rp($b['shr']) }}</td>
                        <td class="text-end fw-bold">{{ $rp($b['shu']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada simpanan wajib, SHR, atau pembayaran pinjaman di tahun {{ $tahun }}.</td></tr>
                @endforelse
            </tbody>
            @if ($baris)
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="2">Total</td>
                        <td class="text-end">{{ $rp($total['wajib']) }}</td>
                        <td class="text-end">{{ $rp($total['jasa']) }}</td>
                        <td class="text-end">{{ $rp($total['shr']) }}</td>
                        <td class="text-end">{{ $rp($total['shu']) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

@if (! $terkunci && $baris)
    <form method="POST" action="{{ route('admin.shu.simpan') }}" class="mb-3"
          onsubmit="return confirm('Simpan dan kunci hasil SHU {{ $tahun }}? Setelah disimpan, angkanya tidak berubah lagi (hanya SuperAdmin yang bisa membuka kuncinya).');">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <button type="submit" class="tb tb-ungu"><i class="bi bi-lock"></i> Simpan dan Kunci Hasil SHU {{ $tahun }}</button>
    </form>
@endif

{{-- Penjelasan --}}
<div class="panel-aksi">
    <div class="judul">Cara menghitung</div>
    <p class="mb-2"><strong>SHU anggota = (Simpanan Wajib × {{ \App\Support\Shu::PERSEN_WAJIB }}%) + (Jasa Pinjaman × {{ \App\Support\Shu::PERSEN_JASA }}%) + (SHR × {{ \App\Support\Shu::PERSEN_SHR }}%)</strong></p>
    <ul class="mb-0 text-muted" style="font-size:14px">
        <li>Hanya catatan di tahun {{ $tahun }} yang dihitung: setoran Simpanan Wajib dan SHR yang lunas, serta jasa dan denda dari cicilan yang dibayar di tahun itu.</li>
        <li>Simpanan Pokok dan Simpanan Lainnya tidak ikut dihitung.</li>
        <li>Pembagian jasa dan pokok dalam sebuah cicilan adalah perkiraan, dengan cara yang sama seperti di Neraca.</li>
        <li>Hasil dibulatkan ke rupiah terdekat. SHR dikembalikan terpisah menjelang Lebaran, tidak termasuk dalam angka SHU ini.</li>
    </ul>
</div>
@endsection