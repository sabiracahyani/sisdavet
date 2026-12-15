{{--
    StatusTag (DESIGN.md bagian 2): tag berlatar tint, teks gelap, sudut 4 px, selalu bertulisan.
    Pemakaian: <x-status-tag :status="$cavet->status->kode" /> (enum dengan method label)
    atau <x-status-tag label="Hidup" nada="ms" /> untuk status lain.
    Nada: draft (abu), proses (biru), kembali (kuning), tolak (merah), ms (hijau).
--}}
@props(['status' => null, 'label' => null, 'nada' => null])

@php
    $nada ??= match ($status?->value) {
        'DIAJUKAN_KE_TP1', 'DITERUSKAN_KE_PUSAT', 'MENUNGGU_PENETAPAN' => 'proses',
        'DIKEMBALIKAN' => 'kembali',
        'DITOLAK', 'TMS' => 'tolak',
        'MS', 'DISETUJUI' => 'ms',
        default => 'draft',
    };

    $label ??= $status?->label() ?? '';

    $warna = match ($nada) {
        'proses' => 'bg-status-proses text-status-proses-foreground',
        'kembali' => 'bg-status-kembali text-status-kembali-foreground',
        'tolak' => 'bg-status-tolak text-status-tolak-foreground',
        'ms' => 'bg-status-ms text-status-ms-foreground',
        default => 'bg-status-draft text-status-draft-foreground',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex h-6 items-center rounded-sm px-2 text-xs font-medium whitespace-nowrap $warna"]) }}>
    {{ $label }}
</span>
