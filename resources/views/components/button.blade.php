{{--
    Tombol sesuai DESIGN.md bagian 6. Varian: utama, sekunder, bahaya, tautan.
    Dengan href menjadi tautan <a>, tanpa href menjadi <button>.
    Maksimal satu tombol utama per layar.
--}}
@props(['varian' => 'utama', 'href' => null, 'type' => 'button'])

@php
    $dasar = 'inline-flex items-center justify-center gap-2 rounded-control text-sm font-semibold '
        .'transition-colors duration-150 disabled:opacity-60';

    // Ukuran tombol tidak dipasang pada varian tautan, agar tautan sejajar dengan teks di sekitarnya.
    // (Memasang px-0 untuk menimpa px-4 tidak andal karena urutan kelas Tailwind tidak mengikuti urutan tulisan.)
    $ukuran = 'h-11 md:h-10 px-4';

    $gaya = match ($varian) {
        'utama' => "$ukuran bg-brand-900 text-white hover:bg-brand-700 active:bg-brand-900",
        'sekunder' => "$ukuran border border-brand-900 bg-surface text-brand-900 hover:bg-brand-50 active:bg-brand-100",
        'bahaya' => "$ukuran bg-danger text-white hover:bg-bahaya-teks active:bg-danger",
        'tautan' => 'text-brand-900 underline-offset-4 hover:underline active:text-brand-700',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "$dasar $gaya"]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "$dasar $gaya"]) }}>{{ $slot }}</button>
@endif
