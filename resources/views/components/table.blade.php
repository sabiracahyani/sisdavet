{{--
    Kerangka tabel sesuai DESIGN.md bagian 6. Dibungkus area gulir horizontal untuk layar sempit.
    Isi slot berupa <thead> dan <tbody>. Header memakai <th scope="col">.
    Gaya sel dipasang lewat kelas di sini agar halaman tidak menulis warna mentah.
--}}
@props(['keterangan'])

<div class="overflow-x-auto rounded-card border border-line bg-surface">
    <table {{ $attributes->merge(['class' => 'w-full text-sm text-left
        [&_th]:h-10 [&_th]:px-4 [&_th]:bg-bg [&_th]:text-xs [&_th]:font-semibold [&_th]:text-muted [&_th]:whitespace-nowrap
        [&_td]:h-11 [&_td]:px-4 [&_td]:py-2 [&_tbody_tr]:border-t [&_tbody_tr]:border-line [&_tbody_tr:hover]:bg-brand-50']) }}>
        <caption class="sr-only">{{ $keterangan }}</caption>
        {{ $slot }}
    </table>
</div>
