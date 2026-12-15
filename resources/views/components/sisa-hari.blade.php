{{--
    Penanda sisa waktu perbaikan berkas DIKEMBALIKAN (DESIGN.md, layar verifikasi):
    abu-abu bila 6 hari kerja atau lebih, kuning bila 0 sampai 5, merah "Lewat batas" bila terlampaui.
    Ambang ini usulan dan bisa diubah.
--}}
@props(['batas'])

@php
    $sisa = $batas ? \App\Support\HariKerja::sisa($batas) : null;

    [$label, $nada] = match (true) {
        ! $batas => [null, null],
        $sisa === null => ['Lewat batas', 'tolak'],
        $sisa === 0 => ['Batas hari ini', 'kembali'],
        $sisa <= 5 => ["Sisa {$sisa} hari kerja", 'kembali'],
        default => ["Sisa {$sisa} hari kerja", 'draft'],
    };
@endphp

@if ($label)
    <x-status-tag :label="$label" :nada="$nada" {{ $attributes }} />
@endif
