{{--
    Lencana status sesuai DESIGN.md bagian 2. Status selalu berupa teks, warna hanya penguat.
    Pemakaian: <x-status-badge :status="$cavet->status->kode" /> (enum dengan method label)
    atau <x-status-badge label="Hidup" nada="berhasil" /> untuk status lain.
--}}
@props(['status' => null, 'label' => null, 'nada' => null])

@php
    $kode = $status?->value;

    $nada ??= match ($kode) {
        'DRAFT' => 'netral',
        'DIAJUKAN_KE_TP1' => 'info',
        'DIKEMBALIKAN' => 'peringatan',
        'DITOLAK' => 'bahaya',
        'DITERUSKAN_KE_PUSAT' => 'indigo',
        'MENUNGGU_PENETAPAN' => 'teal',
        'MS', 'DISETUJUI' => 'berhasil',
        'TMS' => 'slate',
        default => 'netral',
    };

    $label ??= $status?->label() ?? '';

    $warna = match ($nada) {
        'info' => 'bg-info-latar text-info-teks',
        'peringatan' => 'bg-peringatan-latar text-peringatan-teks',
        'berhasil' => 'bg-berhasil-latar text-berhasil-teks',
        'bahaya' => 'bg-bahaya-latar text-bahaya-teks',
        'indigo' => 'bg-indigo-latar text-indigo-teks',
        'teal' => 'bg-teal-latar text-teal-teks',
        'slate' => 'bg-slate-latar text-slate-teks',
        default => 'bg-netral-latar text-netral-teks',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-control px-2 py-0.5 text-xs font-semibold whitespace-nowrap $warna"]) }}>
    {{ $label }}
</span>
