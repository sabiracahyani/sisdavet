{{--
    Toolbar halaman daftar (DESIGN.md bagian 6): pencarian, filter tambahan (slot), jumlah baris, Terapkan, Atur ulang.
    Dikirim lewat GET agar alamat bisa disimpan dan dibagikan. Label isian tersembunyi secara visual tetapi
    tetap dibaca pembaca layar; teks pilihan pertama setiap select menjelaskan dirinya ("Semua status").
    Prop chip: daftar filter aktif [['label' => 'Status: Draft', 'hapus' => url]], tampil di bawah toolbar.
--}}
@props(['action', 'cari' => '', 'labelCari', 'petunjuk' => null, 'chip' => []])

@php
    $perHalaman = \App\Support\PerHalaman::dari(request());
    $kelasIsian = 'h-11 md:h-9 rounded-md border border-input bg-card px-3 text-sm text-foreground';
@endphp

<form method="get" action="{{ $action }}" role="search" aria-label="{{ $labelCari }}"
      class="mb-3 flex flex-wrap items-center gap-2">
    <label for="cari" class="sr-only">{{ $labelCari }}</label>
    <input id="cari" name="cari" type="search" value="{{ $cari }}" placeholder="{{ $labelCari }}"
           @if ($petunjuk) aria-describedby="cari-petunjuk" title="{{ $petunjuk }}" @endif
           {{ $attributes->merge(['class' => "$kelasIsian w-full sm:w-72 placeholder:text-muted-foreground"]) }}>
    @if ($petunjuk)
        <span id="cari-petunjuk" class="sr-only">{{ $petunjuk }}</span>
    @endif

    {{ $slot }}

    <label for="per_halaman" class="sr-only">Jumlah baris per halaman</label>
    <select id="per_halaman" name="per_halaman" class="{{ $kelasIsian }}">
        @foreach (config('sisdavet.per_halaman') as $jumlah)
            <option value="{{ $jumlah }}" @selected($perHalaman === $jumlah)>{{ $jumlah }} baris</option>
        @endforeach
    </select>

    <x-button varian="sekunder" type="submit">Terapkan</x-button>
    <x-button varian="sekunder" :href="$action">Atur ulang</x-button>
</form>

@if ($chip)
    <ul aria-label="Filter aktif" class="mb-3 flex flex-wrap gap-2">
        @foreach ($chip as $c)
            <li>
                <a href="{{ $c['hapus'] }}"
                   class="inline-flex h-7 items-center gap-1.5 rounded-sm border border-border bg-card pl-2 pr-1.5 text-xs text-foreground hover:bg-muted">
                    {{ $c['label'] }}
                    <x-ikon nama="tutup" class="size-3.5 text-muted-foreground" />
                    <span class="sr-only">, hapus filter ini</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
