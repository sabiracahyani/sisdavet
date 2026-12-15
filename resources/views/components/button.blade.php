{{--
    Tombol (DESIGN.md bagian 6). Varian: utama, sekunder, bahaya, tautan.
    Dengan href menjadi tautan <a>, tanpa href menjadi <button>.
    Maksimal satu tombol utama per layar. Varian bahaya berupa garis merah, bukan isi,
    agar tidak tertukar dengan tombol utama yang marun.
    Prop besar: tinggi 40 px, hanya untuk tombol Masuk di halaman login.
--}}
@props(['varian' => 'utama', 'href' => null, 'type' => 'button', 'besar' => false])

@php
    $dasar = 'inline-flex items-center justify-center gap-2 rounded-md text-sm font-medium '
        .'transition-colors duration-150 disabled:opacity-60';

    // Ukuran tidak dipasang pada varian tautan, agar tautan sejajar dengan teks di sekitarnya.
    // Di layar sentuh (di bawah 768 px) tinggi 44 px sebagai sasaran sentuh.
    $ukuran = ($besar ? 'h-11 md:h-10' : 'h-11 md:h-9').' px-4';

    $gaya = match ($varian) {
        'utama' => "$ukuran bg-primary text-primary-foreground hover:bg-primary/90",
        'sekunder' => "$ukuran border border-input bg-card text-foreground hover:bg-secondary",
        'bahaya' => "$ukuran border border-destructive bg-card text-destructive hover:bg-status-tolak",
        'tautan' => 'text-primary underline-offset-4 hover:underline',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "$dasar $gaya"]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "$dasar $gaya"]) }}>{{ $slot }}</button>
@endif
