{{--
    Isian form sesuai DESIGN.md bagian 6: label di atas, teks bantu di bawah label,
    pesan galat di bawah isian dengan ikon, penanda "(wajib)" berupa kata.
    Tanpa slot, komponen membuat <input> dengan nilai awal dari old() lalu prop nilai.
    Dengan slot, isian lain (select, textarea) diletakkan di slot dan wajib memakai id="{{ $name }}"
    serta aria-describedby ke "{{ $name }}-bantuan" dan "{{ $name }}-galat" bila ada.
--}}
@props(['label', 'name', 'wajib' => false, 'bantuan' => null, 'type' => 'text', 'nilai' => null])

@php
    $galat = $errors->first($name);
    $idBantuan = $bantuan ? "{$name}-bantuan" : null;
    $idGalat = $galat ? "{$name}-galat" : null;
    $deskripsi = trim(($idBantuan ?? '').' '.($idGalat ?? '')) ?: null;
    $kelasIsian = 'block w-full h-11 md:h-10 px-3 rounded-control border bg-surface text-base md:text-sm text-ink '
        .($galat ? 'border-danger' : 'border-line-strong');
@endphp

<div class="space-y-1">
    <label for="{{ $name }}" class="block text-sm font-semibold text-ink">
        {{ $label }}@if ($wajib) <span class="font-normal text-muted">(wajib)</span>@endif
    </label>

    @if ($bantuan)
        <p id="{{ $idBantuan }}" class="text-xs text-muted">{{ $bantuan }}</p>
    @endif

    @if ($slot->isEmpty())
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
               @if ($type !== 'password') value="{{ old($name, $nilai) }}" @endif
               @if ($wajib) required @endif
               @if ($deskripsi) aria-describedby="{{ $deskripsi }}" @endif
               @if ($galat) aria-invalid="true" @endif
               {{ $attributes->merge(['class' => $kelasIsian]) }}>
    @else
        {{ $slot }}
    @endif

    @if ($galat)
        <p id="{{ $idGalat }}" class="flex items-start gap-1.5 text-sm text-bahaya-teks">
            <x-ikon nama="galat" class="size-4 mt-0.5" />
            <span>{{ $galat }}</span>
        </p>
    @endif
</div>
