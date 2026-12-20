{{-- Avatar inisial: lingkaran berwarna berisi huruf depan nama. Pemakaian: <x-avatar :user="$u" :ukuran="84" /> --}}
@props(['user', 'ukuran' => 40])
<div {{ $attributes->class(['avatar-inisial']) }}
     style="width: {{ $ukuran }}px; height: {{ $ukuran }}px; background: {{ $user->warnaAvatar() }}; font-size: {{ round($ukuran * 0.38) }}px;"
     aria-hidden="true">{{ $user->inisial() }}</div>
