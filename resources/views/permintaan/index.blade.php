@extends('layouts.app')

@section('title', 'Permintaan Perubahan Data')
@section('subtitle', 'Pengajuan perubahan data akun dari anggota dan pengurus')

@section('content')
@php
    $label = \App\Support\PerubahanData::LABEL;
    $saya = auth()->user();
@endphp
<style>
    .kartu-minta { padding: 16px; border-top: 1px solid var(--garis); }
    .kartu-minta:first-of-type { border-top: 0; }
    .kecil-abu { font-size: 13px; color: #666; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif
@if ($errors->any()) <div class="alert alert-danger py-2">{{ $errors->first() }}</div> @endif

{{-- ===== Menunggu keputusan ===== --}}
<div class="panel-dash mb-3" style="height:auto">
    <div class="judul">
        <span>Menunggu Keputusan</span>
        <span class="pill {{ $menunggu->isEmpty() ? 'pill-abu' : 'pill-belum' }}">{{ $menunggu->count() }}</span>
    </div>

    @forelse ($menunggu as $p)
        <div class="kartu-minta">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                <div>
                    <strong>{{ $p->user->nama_lengkap }}</strong>
                    <span class="pill pill-biru ms-1">{{ $p->user->labelPeran() }}</span>
                    <div class="kecil-abu">{{ $p->user->jabatanTampil() }} · diajukan {{ $p->created_at->format('d/m/Y H:i') }}</div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table tabel-dash mb-2">
                    <thead><tr><th style="width:24%">Data</th><th>Data lama</th><th>Diajukan menjadi</th></tr></thead>
                    <tbody>
                        @foreach ($p->data_baru as $kolom => $nilaiBaru)
                            @php
                                $lama = $p->data_lama[$kolom] ?? null;
                                $kini = $p->user->{$kolom};
                                $sudahBerubah = (string) $kini !== (string) $lama;
                            @endphp
                            <tr>
                                <td>{{ $label[$kolom] ?? $kolom }}</td>
                                <td>
                                    {{ filled($lama) ? $lama : '-' }}
                                    @if ($sudahBerubah)
                                        <div class="text-warning-emphasis" style="font-size:12px">
                                            <i class="bi bi-exclamation-triangle"></i> Data akun sudah berubah sejak diajukan, sekarang: {{ filled($kini) ? $kini : '-' }}
                                        </div>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ filled($nilaiBaru) ? $nilaiBaru : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($p->alasan)
                <div class="kecil-abu mb-2">Alasan pemohon: {{ $p->alasan }}</div>
            @endif

            <div class="d-flex gap-2 flex-wrap">
                <form method="POST" action="{{ route('admin.permintaan.setujui', $p) }}"
                      onsubmit="return confirm('Setujui pengajuan ini? Data akun langsung berubah.')">
                    @csrf
                    <button type="submit" class="tb tb-biru"><i class="bi bi-check-lg"></i> Setujui</button>
                </form>
                <button type="button" class="tb tb-gelap" data-bs-toggle="modal" data-bs-target="#modalTolak"
                        data-url="{{ route('admin.permintaan.tolak', $p) }}" data-nama="{{ $p->user->nama_lengkap }}">
                    <i class="bi bi-x-lg"></i> Tolak
                </button>
            </div>
        </div>
    @empty
        <div class="text-center text-muted py-4 px-3">Tidak ada permintaan yang menunggu. Semua sudah beres.</div>
    @endforelse
</div>

{{-- ===== Riwayat keputusan ===== --}}
<div class="panel-dash" style="height:auto">
    <div class="judul"><span>Riwayat Keputusan</span></div>
    <div class="table-responsive">
        <table class="table tabel-dash">
            <thead>
                <tr><th>Waktu</th><th>Pemohon</th><th>Perubahan</th><th>Status</th><th>Diputuskan Oleh</th></tr>
            </thead>
            <tbody>
                @forelse ($riwayat as $r)
                    <tr>
                        <td class="text-nowrap">{{ ($r->diputuskan_pada ?? $r->updated_at)->format('d/m/Y H:i') }}</td>
                        <td>{{ $r->user->nama_lengkap }} <span class="kecil-abu">({{ $r->user->labelPeran() }})</span></td>
                        <td style="font-size:13px">
                            {{ \App\Support\PerubahanData::ringkas($r->data_lama, $r->data_baru) }}
                            @if ($r->status === 'ditolak' && $r->alasan_tolak)
                                <div class="kecil-abu">Alasan penolakan: {{ $r->alasan_tolak }}</div>
                            @endif
                        </td>
                        <td><span class="pill {{ $r->kelasPill() }}">{{ $r->labelStatus() }}</span></td>
                        <td>{{ $r->diputuskan_oleh_nama ?: ($r->status === 'dibatalkan' ? 'Pemohon' : '-') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($riwayat->hasPages())
        <div class="px-3 pb-3">{{ $riwayat->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

{{-- ===== Jendela tolak ===== --}}
<div class="modal fade" id="modalTolak" tabindex="-1" aria-labelledby="judulTolak" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content" id="formTolak">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="judulTolak">Tolak pengajuan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Pengajuan dari <strong id="namaTolak"></strong> akan ditolak. Alasan ini terlihat oleh pemilik akun.</p>
                <label class="form-label fw-semibold" for="alasanTolak">Alasan penolakan</label>
                <textarea id="alasanTolak" name="alasan_tolak" class="form-control" rows="3" maxlength="255" required></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="tb tb-gelap">Tolak Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Jendela tolak: isi alamat tujuan dan nama pemohon sesuai tombol yang diklik
    document.getElementById('modalTolak').addEventListener('show.bs.modal', function (e) {
        var tombol = e.relatedTarget;
        document.getElementById('formTolak').action = tombol.dataset.url;
        document.getElementById('namaTolak').textContent = tombol.dataset.nama;
        document.getElementById('alasanTolak').value = '';
    });
</script>
@endsection
