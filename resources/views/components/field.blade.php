{{--
    Isian form sesuai DESIGN.md bagian 6: label di atas, teks bantu di bawah label,
    pesan galat di bawah isian dengan ikon, penanda "(wajib)" berupa kata.
    Tanpa slot, komponen membuat <input> dengan nilai awal dari old() lalu prop nilai.
    Dengan slot, isian lain (select, textarea) diletakkan di slot dan wajib memakai id yang sama
    (bawaan sama dengan name) serta aria-describedby ke "{id}-bantuan" dan "{id}-galat" bila ada.
    Prop id dipakai bila satu halaman memuat dua isian dengan name yang sama.
    Prop besar: tinggi 40 px, hanya untuk halaman login.
    Isian kata sandi mendapat tombol mata untuk menampilkan atau menyembunyikan isinya (data-intip-sandi di app.js).
    Tombol disembunyikan sampai JavaScript aktif, jadi tanpa JavaScript isian tetap berfungsi biasa.
--}}
@props(['label', 'name', 'id' => null, 'wajib' => false, 'bantuan' => null, 'type' => 'text', 'nilai' => null, 'besar' => false])

@php
    $id ??= $name;
    $galat = $errors->first($name);
    $idBantuan = $bantuan ? "{$id}-bantuan" : null;
    $idGalat = $galat ? "{$id}-galat" : null;
    $deskripsi = trim(($idBantuan ?? '').' '.($idGalat ?? '')) ?: null;
    // Tinggi 36 px, atau 40 px (besar) khusus halaman login. 44 px di layar sentuh.
    $kelasIsian = 'block w-full h-11 '.($besar ? 'md:h-10' : 'md:h-9').' px-3 rounded-md border bg-card text-sm text-foreground placeholder:text-muted-foreground '
        .($galat ? 'border-destructive' : 'border-input');
@endphp

{{--
    Empat baris tetap: label, teks bantu, isian, galat. Di dalam grid form (misalnya md:grid-cols-2),
    baris ini dibagi dengan isian di sebelahnya lewat subgrid, sehingga kotak isian tetap sejajar
    walaupun hanya salah satu yang punya teks bantu. Di luar grid, subgrid diabaikan dan baris
    kosong tidak menambah jarak karena jarak diberikan lewat margin, bukan gap.
--}}
<div class="grid grid-rows-subgrid row-span-4 gap-y-0 content-start">
    <label for="{{ $id }}" class="row-start-1 block text-sm font-medium text-foreground">
        {{ $label }}@if ($wajib) <span class="font-normal text-muted-foreground">(wajib)</span>@endif
    </label>

    @if ($bantuan)
        <p id="{{ $idBantuan }}" class="row-start-2 mt-1 text-xs text-muted-foreground">{{ $bantuan }}</p>
    @endif

    <div class="row-start-3 mt-1">
        @if ($slot->isEmpty() && $type === 'password')
            <div class="relative" data-intip-sandi>
                <input id="{{ $id }}" name="{{ $name }}" type="password"
                       @if ($wajib) required @endif
                       @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
                       @if ($galat) aria-invalid="true" @endif
                       {{ $attributes->merge(['class' => $kelasIsian.' pr-12']) }}>
                <button type="button" hidden aria-controls="{{ $id }}" aria-pressed="false" aria-label="Tampilkan kata sandi"
                        class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-md text-muted-foreground hover:text-primary">
                    <x-ikon nama="mata" data-ikon-tampil />
                    <x-ikon nama="mata-tutup" data-ikon-sembunyi class="size-5 shrink-0 hidden" />
                </button>
            </div>
        @elseif ($slot->isEmpty())
            <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
                   @if ($type !== 'password') value="{{ old($name, $nilai) }}" @endif
                   @if ($wajib) required @endif
                   @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
                   @if ($galat) aria-invalid="true" @endif
                   {{ $attributes->merge(['class' => $kelasIsian]) }}>
        @else
            {{ $slot }}
        @endif
    </div>

    @if ($galat)
        <p id="{{ $idGalat }}" class="row-start-4 mt-1 flex items-start gap-1.5 text-sm text-destructive">
            <x-ikon nama="galat" class="size-4 mt-0.5" />
            <span>{{ $galat }}</span>
        </p>
    @endif
</div>
