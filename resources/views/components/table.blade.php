{{--
    Kerangka tabel (DESIGN.md bagian 6). Header 40 px, baris 44 px, garis antarbaris, tanpa zebra.
    Isi slot berupa <thead> dan <tbody>. Header memakai <th scope="col">.
    Bila kolom terakhir adalah Aksi (bawaan), kolom itu menempel di kanan saat tabel digulir mendatar,
    sehingga tautan Lihat tidak pernah terpotong. Tabel tanpa kolom Aksi memakai :aksi="false".
--}}
@props(['keterangan', 'aksi' => true])

@php
    $kelasAksi = $aksi
        ? ' [&_th:last-child]:sticky [&_th:last-child]:right-0 [&_td:last-child]:sticky [&_td:last-child]:right-0'
          .' [&_td:last-child]:bg-card [&_tbody_tr:hover_td:last-child]:bg-muted'
          .' [&_th:last-child]:border-l [&_td:last-child]:border-l [&_th:last-child]:border-border [&_td:last-child]:border-border'
          .' [&_th:last-child]:whitespace-nowrap [&_td:last-child]:whitespace-nowrap'
        : '';
@endphp

<div class="overflow-x-auto kartu">
    <table {{ $attributes->merge(['class' => 'w-full text-sm text-left
        [&_th]:h-10 [&_th]:px-4 [&_th]:bg-background [&_th]:text-xs [&_th]:font-medium [&_th]:text-muted-foreground [&_th]:whitespace-nowrap
        [&_td]:h-11 [&_td]:px-4 [&_td]:py-2 [&_tbody_tr]:border-t [&_tbody_tr]:border-border [&_tbody_tr:hover]:bg-muted'.$kelasAksi]) }}>
        <caption class="sr-only">{{ $keterangan }}</caption>
        {{ $slot }}
    </table>
</div>
