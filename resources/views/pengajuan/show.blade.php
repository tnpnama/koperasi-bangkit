@extends('layouts.app')

@section('title', 'Detail Pengajuan Pinjaman')
@section('subtitle', $pengajuan->nama_anggota)

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $super = auth()->user()->isSuperadmin();
    $bisaDiputuskan = in_array($pengajuan->status, ['menunggu_review', 'antrean'], true);
    $persen = str_replace('.', ',', config('pinjaman.jasa_persen'));

    // Dana pengajuan yang sudah disetujui sudah dicadangkan, jadi cukup bila sisa dana tidak minus
    $sudahDicadangkan = in_array($pengajuan->status, ['disetujui_admin', 'disetujui_superadmin'], true);
    $danaCukup = $sudahDicadangkan ? $dana['tersedia'] >= 0 : $dana['tersedia'] >= $pengajuan->nominal;
@endphp
<style>
    .tabel-info th { font-weight: 500; width: 48%; }
    .tabel-info td { text-align: right; font-weight: 600; }
    .tb:disabled { opacity: .45; cursor: not-allowed; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif
@if ($errors->any())
    <div class="alert alert-danger py-2">
        @foreach ($errors->all() as $pesan) <div>{{ $pesan }}</div> @endforeach
    </div>
@endif

<div class="mb-3">
    <a href="{{ route('admin.pengajuan.index') }}" class="text-decoration-none">← Kembali ke Daftar Pengajuan</a>
</div>

@if ($pengajuan->user_id === auth()->id())
    <div class="alert alert-info py-2 small">
        Ini pengajuan dari akun Anda sendiri. Prosesnya tetap sama seperti pengajuan anggota lain, dan tercatat atas nama Anda.
    </div>
@endif

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="panel-dash">
            <div class="judul"><span>Informasi Pengaju</span></div>
            <table class="table tabel-dash tabel-info mb-0">
                <tr><th>Nama</th><td>{{ $pengajuan->nama_anggota }}</td></tr>
                <tr><th>NIP</th><td>{{ $pemohon->nip ?: '-' }}</td></tr>
                <tr><th>Jabatan</th><td>{{ $pemohon->jabatan }}</td></tr>
                <tr><th>Total Simpanan</th><td>{{ $rp($saldo['total']) }}</td></tr>
                <tr><th>Pinjaman Aktif Saat Ini</th><td>{{ $rp($pinjamanAktif) }}</td></tr>
            </table>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-dash">
            <div class="judul"><span>Detail Pengajuan</span></div>
            <table class="table tabel-dash tabel-info mb-0">
                <tr><th>Jenis Pinjaman</th><td>{{ $pengajuan->labelJenis() }}</td></tr>
                <tr><th>Nominal</th><td>{{ $rp($pengajuan->nominal) }}</td></tr>
                <tr><th>{{ $pengajuan->jenis === 'bulanan' ? 'Tenor' : 'Batas pelunasan' }}</th><td>{{ $pengajuan->tenor }} Bulan</td></tr>
                <tr><th>Jasa ({{ $persen }}% × {{ $pengajuan->tenor }} bln)</th><td>{{ $rp($pengajuan->jasa_total) }}</td></tr>
                <tr><th>Total yang dibayar</th><td>{{ $rp($pengajuan->total_bayar) }}</td></tr>
                <tr>
                    <th>Cicilan/bln (est.)</th>
                    <td>{{ $pengajuan->jenis === 'bulanan' ? $rp($pengajuan->cicilan_per_bulan) : 'Bebas, kapan saja' }}</td>
                </tr>
                <tr><th>Tgl Pengajuan</th><td>{{ $pengajuan->created_at->locale('id')->translatedFormat('j F Y, H:i') }}</td></tr>
                <tr>
                    <th>Status</th>
                    <td>
                        <span class="pill {{ $pengajuan->kelasPill() }}">{{ $pengajuan->labelStatus() }}</span>
                        @if ($posisi) <small class="text-muted">antrean ke-{{ $posisi }}</small> @endif
                    </td>
                </tr>
                @if ($pengajuan->keterangan)
                    <tr><th>Keperluan</th><td>{{ $pengajuan->keterangan }}</td></tr>
                @endif
            </table>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="panel-dash">
            <div class="judul"><span>Dana Koperasi</span></div>
            <table class="table tabel-dash tabel-info mb-0">
                <tr><th>Total simpanan anggota</th><td>{{ $rp($dana['simpanan']) }}</td></tr>
                <tr><th>Modal awal</th><td>{{ $rp($dana['modal']) }}</td></tr>
                <tr><th>Pembayaran pinjaman masuk</th><td>+ {{ $rp($dana['pembayaran']) }}</td></tr>
                <tr><th>Pinjaman yang sudah cair</th><td>− {{ $rp($dana['dicairkan']) }}</td></tr>
                <tr><th>Disetujui, belum cair</th><td>− {{ $rp($dana['dicadangkan']) }}</td></tr>
                <tr>
                    <th>Dana tersedia</th>
                    <td class="{{ $danaCukup ? 'text-success' : 'text-danger' }}">{{ $rp(max($dana['tersedia'], 0)) }}</td>
                </tr>
                <tr><th>Dalam antrean</th><td>{{ $jumlahAntrean }} pengajuan</td></tr>
            </table>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="panel-dash" style="height:auto">

            {{-- ===== 1. Keputusan Admin ===== --}}
            @if ($bisaDiputuskan)
                <div class="judul"><span>Keputusan Admin</span></div>
                <div class="px-3 pb-3">
                    <p class="small mb-2">Periksa kelayakan pengajuan: dana koperasi mencukupi dan tidak ada antrean yang harus didahulukan.</p>

                    @if ($alasanBlok)
                        <div class="alert alert-warning py-2 small">{{ $alasanBlok }}</div>
                    @else
                        <div class="alert alert-success py-2 small">Dana mencukupi dan tidak ada antrean yang mendahului. Pengajuan ini bisa disetujui.</div>
                    @endif

                    <form method="POST">
                        @csrf
                        <label class="form-label fw-bold small">
                            Catatan Admin <span class="text-muted fw-normal">(opsional, wajib bila menolak)</span>
                        </label>
                        <textarea name="catatan" class="form-control mb-3" rows="3" maxlength="500"
                                  placeholder="Tambahkan catatan jika diperlukan...">{{ old('catatan') }}</textarea>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="tb tb-gelap" @disabled($alasanBlok)
                                    formaction="{{ route('admin.pengajuan.setujui', $pengajuan) }}">
                                <i class="bi bi-check2"></i> Setujui &amp; Teruskan ke SuperAdmin
                            </button>

                            @if ($pengajuan->status === 'menunggu_review')
                                <button type="submit" class="tb tb-oranye"
                                        formaction="{{ route('admin.pengajuan.antrean', $pengajuan) }}">
                                    <i class="bi bi-hourglass-split"></i> Masukkan ke Antrean
                                </button>
                            @endif

                            <button type="submit" class="tb tb-ungu"
                                    formaction="{{ route('admin.pengajuan.tolak', $pengajuan) }}"
                                    onclick="return confirm('Tolak pengajuan ini?')">
                                <i class="bi bi-x-lg"></i> Tolak Pengajuan
                            </button>
                        </div>
                    </form>
                </div>

            {{-- ===== 2. Keputusan SuperAdmin ===== --}}
            @elseif ($pengajuan->status === 'disetujui_admin')
                <div class="judul"><span>Keputusan SuperAdmin</span></div>
                <div class="px-3 pb-3">
                    <div class="small mb-2">
                        Diteruskan oleh Admin: <strong>{{ $pengajuan->diproses_admin_nama }}</strong>
                        ({{ $pengajuan->diproses_admin_pada?->format('d/m/Y H:i') }})
                        @if ($pengajuan->catatan_admin) <div class="text-muted">Catatan: {{ $pengajuan->catatan_admin }}</div> @endif
                    </div>

                    @if ($super)
                        <form method="POST">
                            @csrf
                            <label class="form-label fw-bold small">
                                Catatan SuperAdmin <span class="text-muted fw-normal">(opsional, wajib bila menolak)</span>
                            </label>
                            <textarea name="catatan" class="form-control mb-3" rows="3" maxlength="500"
                                      placeholder="Tambahkan catatan jika diperlukan..."></textarea>

                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="tb tb-gelap" @disabled(! $danaCukup)
                                        formaction="{{ route('admin.persetujuan.setujui', $pengajuan) }}"
                                        onclick="return confirm('Setujui pinjaman ini?')">
                                    <i class="bi bi-check2"></i> Setujui Pinjaman
                                </button>
                                <button type="submit" class="tb tb-ungu"
                                        formaction="{{ route('admin.persetujuan.tolak', $pengajuan) }}"
                                        onclick="return confirm('Tolak pengajuan ini?')">
                                    <i class="bi bi-x-lg"></i> Tolak Pengajuan
                                </button>
                            </div>
                            @unless ($danaCukup)
                                <div class="small text-danger mt-2">Dana koperasi sekarang tidak mencukupi, jadi belum bisa disetujui.</div>
                            @endunless
                        </form>
                    @else
                        <div class="alert alert-info py-2 small mb-0">
                            Menunggu keputusan SuperAdmin. Persetujuan hanya bisa dilakukan dari akun SuperAdmin.
                        </div>
                    @endif
                </div>

            {{-- ===== 3. Pencairan dana ===== --}}
            @elseif ($pengajuan->status === 'disetujui_superadmin')
                <div class="judul"><span>Pencairan Dana</span></div>
                <div class="px-3 pb-3">
                    <div class="alert alert-success py-2 small">
                        Disetujui SuperAdmin <strong>{{ $pengajuan->diproses_superadmin_nama }}</strong>
                        ({{ $pengajuan->diproses_superadmin_pada?->format('d/m/Y H:i') }}).
                        @if ($pengajuan->catatan_superadmin) Catatan: {{ $pengajuan->catatan_superadmin }} @endif
                    </div>

                    <form method="POST" action="{{ route('admin.pengajuan.cairkan', $pengajuan) }}">
                        @csrf
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Tanggal Pencairan</label>
                                <input type="date" name="tanggal" class="form-control"
                                       value="{{ old('tanggal', now()->toDateString()) }}"
                                       min="{{ $pengajuan->created_at->toDateString() }}" max="{{ now()->toDateString() }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">Cara Pencairan</label>
                                <select name="metode" class="form-select">
                                    <option value="tunai" @selected(old('metode') === 'tunai')>Tunai</option>
                                    <option value="transfer" @selected(old('metode') === 'transfer')>Transfer</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                            <input type="text" name="catatan" class="form-control" maxlength="255" value="{{ old('catatan') }}"
                                   placeholder="Contoh: surat perjanjian sudah ditandatangani">
                        </div>

                        <div class="alert alert-light border small">
                            @if ($pengajuan->jenis === 'bulanan')
                                Jadwal <strong>{{ $pengajuan->tenor }} cicilan</strong> otomatis dibuat. Cicilan pertama jatuh tempo
                                <strong>satu bulan setelah tanggal pencairan</strong>.
                            @else
                                Jatuh tempo pelunasan <strong>{{ $pengajuan->tenor }} bulan setelah tanggal pencairan</strong>.
                                Anggota boleh membayar kapan saja sebelum itu.
                            @endif
                        </div>

                        <button type="submit" class="tb tb-ungu"
                                onclick="return confirm('Cairkan dana {{ $rp($pengajuan->nominal) }} untuk {{ addslashes($pengajuan->nama_anggota) }}? Setelah dicairkan, jadwal cicilan tidak bisa dibatalkan.')">
                            <i class="bi bi-cash-coin"></i> Cairkan Dana
                        </button>
                    </form>
                </div>

            {{-- ===== 4. Sudah selesai diputuskan ===== --}}
            @else
                <div class="judul"><span>Hasil Keputusan</span></div>
                <div class="px-3 pb-3">
                    <p class="mb-2">Status sekarang:
                        <span class="pill {{ $pengajuan->kelasPill() }}">{{ $pengajuan->labelStatus() }}</span>
                    </p>
                    @if ($pengajuan->diproses_admin_nama)
                        <div class="small">
                            Diproses Admin: <strong>{{ $pengajuan->diproses_admin_nama }}</strong>
                            ({{ $pengajuan->diproses_admin_pada?->format('d/m/Y H:i') }})
                        </div>
                    @endif
                    @if ($pengajuan->catatan_admin)
                        <div class="small mt-1">Catatan Admin: {{ $pengajuan->catatan_admin }}</div>
                    @endif
                    @if ($pengajuan->diproses_superadmin_nama)
                        <div class="small mt-1">
                            Diproses SuperAdmin: <strong>{{ $pengajuan->diproses_superadmin_nama }}</strong>
                            ({{ $pengajuan->diproses_superadmin_pada?->format('d/m/Y H:i') }})
                        </div>
                    @endif
                    @if ($pengajuan->catatan_superadmin)
                        <div class="small mt-1">Catatan SuperAdmin: {{ $pengajuan->catatan_superadmin }}</div>
                    @endif

                    @if ($pengajuan->pinjamanCair)
                        <a href="{{ route('admin.pinjaman.show', $pengajuan->pinjamanCair) }}" class="tb tb-biru mt-3">
                            <i class="bi bi-folder2-open"></i> Lihat Pinjaman &amp; Jadwal Cicilan
                        </a>
                    @endif
                </div>
            @endif

        </div>
    </div>
</div>

<div class="panel-dash" style="height:auto">
    <div class="judul"><span>Riwayat Proses</span></div>
    <div class="table-responsive">
        <table class="table tabel-dash">
            <thead><tr><th>Waktu</th><th>Aksi</th><th>Keterangan</th><th>Oleh</th></tr></thead>
            <tbody>
                @forelse ($pengajuan->riwayat as $r)
                    <tr>
                        <td class="text-nowrap">{{ $r->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $r->aksi }}</td>
                        <td>{{ $r->keterangan ?: '-' }}</td>
                        <td>{{ $r->oleh_nama }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
