{{-- Kolom tanda tangan. $kolom: daftar jabatan, misalnya ['Bendahara', 'Ketua'] --}}
@php
    $nama = [
        'Ketua'     => config('koperasi.ketua'),
        'Bendahara' => config('koperasi.bendahara'),
    ];
@endphp
<div class="ttd">
    @foreach ($kolom as $jabatan)
        <div class="kolom">
            <div>{{ $jabatan }}</div>
            <div class="ruang"></div>
            <span class="garis">{{ ($nama[$jabatan] ?? '') ?: '(................................)' }}</span>
        </div>
    @endforeach
</div>