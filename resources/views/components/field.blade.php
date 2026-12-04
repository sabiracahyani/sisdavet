{{--
    Isian form sesuai DESIGN.md bagian 6: label di atas, teks bantu di bawah label,
    pesan galat di bawah isian dengan ikon, penanda "(wajib)" berupa kata.
    Tanpa slot, komponen membuat <input> dengan nilai awal dari old() lalu prop nilai.
    Dengan slot, isian lain (select, textarea) diletakkan di slot dan wajib memakai id yang sama
    (bawaan sama dengan name) serta aria-describedby ke "{id}-bantuan" dan "{id}-galat" bila ada.
    Prop id dipakai bila satu halaman memuat dua isian dengan name yang sama.
--}}
@props(['label', 'name', 'id' => null, 'wajib' => false, 'bantuan' => null, 'type' => 'text', 'nilai' => null])

@php
    $id ??= $name;
    $galat = $errors->first($name);
    $idBantuan = $bantuan ? "{$id}-bantuan" : null;
    $idGalat = $galat ? "{$id}-galat" : null;
    $deskripsi = trim(($idBantuan ?? '').' '.($idGalat ?? '')) ?: null;
    $kelasIsian = 'block w-full h-11 md:h-10 px-3 rounded-control border bg-surface text-base md:text-sm text-ink '
        .($galat ? 'border-danger' : 'border-line-strong');
@endphp

{{--
    Empat baris tetap: label, teks bantu, isian, galat. Di dalam grid form (misalnya md:grid-cols-2),
    baris ini dibagi dengan isian di sebelahnya lewat subgrid, sehingga kotak isian tetap sejajar
    walaupun hanya salah satu yang punya teks bantu. Di luar grid, subgrid diabaikan dan baris
    kosong tidak menambah jarak karena jarak diberikan lewat margin, bukan gap.
--}}
<div class="grid grid-rows-subgrid row-span-4 gap-y-0 content-start">
    <label for="{{ $id }}" class="row-start-1 block text-sm font-semibold text-ink">
        {{ $label }}@if ($wajib) <span class="font-normal text-muted">(wajib)</span>@endif
    </label>

    @if ($bantuan)
        <p id="{{ $idBantuan }}" class="row-start-2 mt-1 text-xs text-muted">{{ $bantuan }}</p>
    @endif

    <div class="row-start-3 mt-1">
        @if ($slot->isEmpty())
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
        <p id="{{ $idGalat }}" class="row-start-4 mt-1 flex items-start gap-1.5 text-sm text-bahaya-teks">
            <x-ikon nama="galat" class="size-4 mt-0.5" />
            <span>{{ $galat }}</span>
        </p>
    @endif
</div>
