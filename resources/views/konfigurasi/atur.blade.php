@extends('layouts.app')

@section('title', 'Konfigurasi Sistem')
@section('subtitle', 'Nominal dan aturan dasar koperasi')

@section('content')
    @if (session('sukses'))
        <div class="alert alert-success">{{ session('sukses') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Perubahan belum disimpan.</strong> Periksa isian berikut:
            <ul class="mb-0">
                @foreach ($errors->all() as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.konfigurasi.update') }}"
          onsubmit="return confirm('Simpan perubahan? Angka baru langsung dipakai untuk transaksi berikutnya.');">
        @csrf
        @method('PUT')

        <div class="row g-3">
            @foreach ($grup as $namaGrup => $baris)
                <div class="col-lg-6">
                    <div class="panel-aksi h-100">
                        <div class="judul">{{ $namaGrup }}</div>

                        @foreach ($baris as $kunci => $d)
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="{{ $kunci }}">{{ $d['label'] }}</label>
                                <div class="input-group">
                                    @if ($d['tipe'] === 'rupiah')
                                        <span class="input-group-text">Rp</span>
                                    @endif

                                    <input type="text" id="{{ $kunci }}" name="{{ $kunci }}"
                                           value="{{ old($kunci, $d['tampil']) }}"
                                           class="form-control @error($kunci) is-invalid @enderror {{ $d['tipe'] === 'rupiah' ? 'input-rupiah' : '' }}"
                                           @if ($d['tipe'] === 'persen') inputmode="decimal" @elseif ($d['tipe'] !== 'teks') inputmode="numeric" @endif
                                           autocomplete="off" {{ empty($d['opsional']) ? 'required' : '' }}>

                                    @if ($d['tipe'] === 'persen')
                                        <span class="input-group-text">%</span>
                                    @elseif ($d['tipe'] === 'bulan')
                                        <span class="input-group-text">bulan</span>
                                    @endif
                                </div>

                                @if (! empty($d['bantuan']))
                                    <div class="form-text">{{ $d['bantuan'] }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
            <button type="submit" class="tb tb-ungu"><i class="bi bi-check2-circle"></i> Simpan Perubahan</button>
            <small class="text-muted">
                @if ($terakhirTeks)
                    Terakhir diubah: {{ $terakhirTeks }}.
                @else
                    Belum pernah diubah, saat ini memakai angka bawaan.
                @endif
            </small>
        </div>

        <p class="text-muted small mt-3 mb-0">
            Batas lama cicilan Pinjaman Bulanan (menurut nominal) belum bisa diatur di sini.
        </p>
    </form>

    <script>
        // Memberi titik pemisah ribuan saat mengetik: 5000000 -> 5.000.000
        document.querySelectorAll('.input-rupiah').forEach(function (el) {
            el.addEventListener('input', function () {
                var angka = el.value.replace(/\D/g, '');
                el.value = angka ? Number(angka).toLocaleString('id-ID') : '';
            });
        });
    </script>
@endsection