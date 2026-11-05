@extends('layouts.app')

@section('title', $template ? 'Edit Template' : 'Template Baru')
@section('subtitle', 'Isi pesan pengingat WhatsApp')

@section('content')
@php
    $tanda = \App\Support\Pengingat::TANDA;
@endphp

@if ($errors->any())
    <div class="alert alert-danger">
        <strong>Template belum disimpan.</strong>
        <ul class="mb-0">
            @foreach ($errors->all() as $pesan) <li>{{ $pesan }}</li> @endforeach
        </ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel-aksi">
            <form method="POST" action="{{ $template ? route('admin.pengingat.template.ubah', $template) : route('admin.pengingat.template.simpan') }}">
                @csrf
                @if ($template) @method('PUT') @endif

                <div class="mb-3">
                    <label class="form-label fw-semibold" for="nama">Nama template</label>
                    <input type="text" id="nama" name="nama" maxlength="60" required
                           class="form-control @error('nama') is-invalid @enderror"
                           value="{{ old('nama', $template->nama ?? '') }}" placeholder="Contoh: Pengingat sopan">
                </div>

                <div class="mb-2">
                    <label class="form-label fw-semibold" for="isi">Isi pesan</label>
                    <textarea id="isi" name="isi" rows="9" maxlength="1000" required
                              class="form-control @error('isi') is-invalid @enderror">{{ old('isi', $template->isi ?? '') }}</textarea>
                </div>

                <div class="mb-3">
                    <div class="form-text mb-1">Klik tanda di bawah untuk menyisipkannya ke isi pesan:</div>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach ($tanda as $kode => $arti)
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-sisip="{{ $kode }}" title="{{ $arti }}">{{ $kode }}</button>
                        @endforeach
                    </div>
                </div>

                <button type="submit" class="tb tb-ungu"><i class="bi bi-check-lg"></i> Simpan Template</button>
                <a href="{{ route('admin.pengingat.index') }}" class="btn btn-outline-dark ms-1">Batal</a>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel-aksi">
            <div class="judul">Arti tanda</div>
            <p class="text-muted small">Tanda dalam kurung kurawal otomatis diganti dengan data masing-masing anggota saat pesan dibuat.</p>
            <table class="table table-sm mb-0">
                @foreach ($tanda as $kode => $arti)
                    <tr><td><code>{{ $kode }}</code></td><td class="small">{{ $arti }}</td></tr>
                @endforeach
            </table>
        </div>
    </div>
</div>

<script>
    // Sisipkan tanda di posisi kursor pada kotak isi pesan
    document.querySelectorAll('[data-sisip]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var kotak = document.getElementById('isi');
            var awal = kotak.selectionStart, akhir = kotak.selectionEnd;
            kotak.value = kotak.value.slice(0, awal) + tombol.dataset.sisip + kotak.value.slice(akhir);
            var posisi = awal + tombol.dataset.sisip.length;
            kotak.focus();
            kotak.setSelectionRange(posisi, posisi);
        });
    });
</script>
@endsection