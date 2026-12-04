{{--
    Penanda sisa waktu perbaikan berkas DIKEMBALIKAN (DESIGN.md, layar verifikasi):
    netral bila 6 hari kerja atau lebih, peringatan bila 0 sampai 5, bahaya "Lewat batas" bila terlampaui.
    Ambang ini usulan dan bisa diubah.
--}}
@props(['batas'])

@php
    $sisa = $batas ? \App\Support\HariKerja::sisa($batas) : null;

    [$label, $nada] = match (true) {
        ! $batas => [null, null],
        $sisa === null => ['Lewat batas', 'bahaya'],
        $sisa === 0 => ['Batas hari ini', 'peringatan'],
        $sisa <= 5 => ["Sisa {$sisa} hari kerja", 'peringatan'],
        default => ["Sisa {$sisa} hari kerja", 'netral'],
    };
@endphp

@if ($label)
    <x-status-badge :label="$label" :nada="$nada" {{ $attributes }} />
@endif
