{{-- Ikon sederhana 20 px, garis lurus. Selalu dekoratif (aria-hidden) karena label teks selalu menyertai. --}}
@props(['nama'])

<svg {{ $attributes->merge(['class' => 'size-5 shrink-0']) }} viewBox="0 0 20 20" fill="none" stroke="currentColor"
     stroke-width="1.6" stroke-linecap="square" stroke-linejoin="miter" aria-hidden="true" focusable="false">
    @switch($nama)
        @case('dashboard')
            <rect x="3" y="3" width="6" height="8" /><rect x="11" y="3" width="6" height="5" />
            <rect x="11" y="10" width="6" height="7" /><rect x="3" y="13" width="6" height="4" />
            @break
        @case('berkas')
            <path d="M5 2.5h7l3 3v12H5z" /><path d="M8 9h5M8 12h5M8 15h3" />
            @break
        @case('periksa')
            <path d="M5 2.5h10v15H5z" /><path d="M7.5 10.5l2 2 3.5-4" />
            @break
        @case('tetapkan')
            <circle cx="10" cy="8" r="5" /><path d="M7.5 8l1.8 1.8L12.8 6.5" /><path d="M7 12.5L6 18l4-2 4 2-1-5.5" />
            @break
        @case('orang')
            <circle cx="10" cy="6.5" r="3.5" /><path d="M3.5 17.5c.8-3.4 3.4-5 6.5-5s5.7 1.6 6.5 5" />
            @break
        @case('menu')
            <path d="M3 5h14M3 10h14M3 15h14" />
            @break
        @case('keluar')
            <path d="M8 3H3.5v14H8" /><path d="M8 10h9M13.5 6.5L17 10l-3.5 3.5" />
            @break
        @case('tutup')
            <path d="M5 5l10 10M15 5L5 15" />
            @break
        @case('galat')
            <circle cx="10" cy="10" r="7.5" /><path d="M10 6v5" /><path d="M10 13.5v.5" />
            @break
        @case('berhasil')
            <circle cx="10" cy="10" r="7.5" /><path d="M6.8 10.2l2.2 2.2 4.3-4.6" />
            @break
        @case('mata')
            <path d="M1.8 10S4.8 4.5 10 4.5 18.2 10 18.2 10 15.2 15.5 10 15.5 1.8 10 1.8 10z" /><circle cx="10" cy="10" r="2.6" />
            @break
        @case('mata-tutup')
            <path d="M1.8 10S4.8 4.5 10 4.5 18.2 10 18.2 10 15.2 15.5 10 15.5 1.8 10 1.8 10z" /><circle cx="10" cy="10" r="2.6" />
            <path d="M3 3l14 14" />
            @break
        @case('panah-bawah')
            <path d="M5.5 8l4.5 4.5L14.5 8" />
            @break
        @case('info')
            <circle cx="10" cy="10" r="7.5" /><path d="M10 9v5" /><path d="M10 6v.5" />
            @break
    @endswitch
</svg>
