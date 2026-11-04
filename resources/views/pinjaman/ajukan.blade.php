@extends('layouts.app')

@section('title', 'Ajukan Pinjaman')
@section('subtitle', 'Isi data pinjaman yang Anda butuhkan')

@section('content')
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif
@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $pesan) <li>{{ $pesan }}</li> @endforeach
        </ul>
    </div>
@endif
@foreach ($terkunci as $alasan)
    <div class="alert alert-warning py-2">{{ $alasan }}</div>
@endforeach

<div class="row g-3">
    <div class="col-lg-6">
        <div class="panel-dash" style="height:auto">
            <div class="judul"><span>Form Pengajuan</span></div>
            <form method="POST" action="{{ route('anggota.ajukan.store') }}" class="px-3 pb-3">
                @csrf

                @include('pinjaman._isian')

                <div class="mb-3">
                    <label class="form-label fw-bold small">Keperluan <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="text" name="keterangan" class="form-control" maxlength="255"
                           value="{{ old('keterangan') }}" placeholder="Contoh: biaya sekolah anak">
                </div>

                <div class="d-flex justify-content-between align-items-center gap-2">
                    <a href="{{ route('anggota.simulasi.index') }}" class="small">Hitung simulasi dulu</a>
                    <div class="d-flex gap-2">
                        <a href="{{ route('anggota.dashboard') }}" class="btn btn-outline-dark">Batal</a>
                        <button type="submit" class="tb tb-ungu" @disabled(count($terkunci) >= 2)>
                            <i class="bi bi-send"></i> Kirim Pengajuan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel-dash" style="height:auto">
            <div class="judul"><span>Ketentuan Singkat</span></div>
            <div class="px-3 pb-3 small">
                <p class="fw-bold mb-1">Pinjaman Bulanan</p>
                <ul>
                    <li>Rp {{ number_format(config('pinjaman.min_nominal'), 0, ',', '.') }} sampai Rp {{ number_format(config('pinjaman.maks_nominal'), 0, ',', '.') }}, dicicil tiap bulan.</li>
                    <li>Jasa {{ str_replace('.', ',', config('pinjaman.jasa_persen')) }}% per bulan dari pokok.</li>
                    <li>Lama cicilan menyesuaikan nominal:
                        @php $tingkat = config('pinjaman.bulanan.tenor_maks'); ksort($tingkat); @endphp
                        @foreach ($tingkat as $batas => $maks)
                            sampai Rp {{ number_format($batas, 0, ',', '.') }}: maks. {{ $maks }} bln{{ $loop->last ? '.' : ';' }}
                        @endforeach
                    </li>
                    <li>Cicilan pertama jatuh tempo satu bulan setelah pencairan.</li>
                </ul>

                <p class="fw-bold mb-1">Pinjaman Sebrakan</p>
                <ul>
                    <li>Maksimal Rp {{ number_format(config('pinjaman.maks_nominal'), 0, ',', '.') }}, dilunasi paling lambat {{ config('pinjaman.sebrakan.tenor_maks') }} bulan.</li>
                    <li>Jasa {{ str_replace('.', ',', config('pinjaman.jasa_persen')) }}% per bulan. Boleh dibayar sekaligus atau dicicil kapan saja.</li>
                </ul>

                <p class="fw-bold mb-1">Lainnya</p>
                <ul class="mb-0">
                    <li>Satu pengajuan aktif untuk tiap jenis. Pengajuan baru bisa dibuat setelah yang lama lunas.</li>
                    <li>Keterlambatan dikenakan denda {{ str_replace('.', ',', config('pinjaman.denda_persen', config('pinjaman.jasa_persen'))) }}% per bulan.</li>
                    <li>Jika dana koperasi belum cukup, pengajuan masuk antrean.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection