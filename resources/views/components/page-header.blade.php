{{--
    Judul halaman sesuai DESIGN.md bagian 5: judul 24 px di kiri atas,
    penelusuran (slot "remah") di atasnya bila halaman bertingkat, aksi utama (slot "aksi") di kanan.
--}}
@props(['judul', 'keterangan' => null])

<div class="mb-6">
    @isset($remah)
        <nav aria-label="Penelusuran" class="mb-2 text-sm text-muted-foreground">{{ $remah }}</nav>
    @endisset

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-semibold text-foreground">{{ $judul }}</h1>
                {{-- Lencana status di samping judul (DESIGN.md, layar detail). --}}
                @isset($lencana){{ $lencana }}@endisset
            </div>
            @if ($keterangan)
                <p class="mt-1 text-sm text-muted-foreground">{{ $keterangan }}</p>
            @endif
        </div>

        @isset($aksi)
            <div class="flex flex-wrap gap-3">{{ $aksi }}</div>
        @endisset
    </div>
</div>
