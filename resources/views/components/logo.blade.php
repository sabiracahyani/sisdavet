{{--
    Logo Kementerian Pertahanan Republik Indonesia, dipakai di sidebar (36 px) dan halaman login (56 px, besar).
    Berkas public/images/logo-kemhan.webp berukuran 128 px agar tetap tajam di layar beresolusi tinggi.
    Lebar dan tinggi ditulis agar tata letak tidak bergeser saat gambar dimuat.
--}}
@props(['besar' => false])

@php $ukuran = $besar ? 56 : 36; @endphp

<img src="{{ asset('images/logo-kemhan.webp') }}" alt="Logo Kementerian Pertahanan Republik Indonesia"
     width="{{ $ukuran }}" height="{{ $ukuran }}"
     {{ $attributes->merge(['class' => ($besar ? 'size-14' : 'size-9').' shrink-0']) }}>
