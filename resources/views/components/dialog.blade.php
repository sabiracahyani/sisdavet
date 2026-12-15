{{--
    Dialog memakai elemen <dialog> bawaan peramban: fokus terperangkap di dalamnya dan Escape menutupnya.
    Dibuka oleh tombol dengan data-buka-dialog="{{ $id }}". Fokus kembali ke tombol pembuka (resources/js/app.js).
    Bayangan tipis hanya di sini karena dialog berada di atas halaman (DESIGN.md bagian 4).
--}}
@props(['id', 'judul'])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-judul"
        {{ $attributes->merge(['class' => 'm-auto w-[calc(100%-2rem)] max-w-lg rounded-(--radius-kartu) border border-border bg-card p-0 text-foreground shadow-(--shadow-dialog) backdrop:bg-foreground/40']) }}>
    <div class="flex items-start justify-between gap-4 border-b border-border px-4 py-4">
        <h2 id="{{ $id }}-judul" class="text-base font-semibold">{{ $judul }}</h2>
        <button type="button" data-tutup-dialog
                class="inline-flex h-11 md:h-9 items-center gap-1.5 rounded-md px-2 text-sm text-muted-foreground hover:bg-muted hover:text-foreground">
            <x-ikon nama="tutup" class="size-4" /> Tutup
        </button>
    </div>
    <div class="px-4 py-4">
        {{ $slot }}
    </div>
    @isset($kaki)
        <div class="flex flex-wrap justify-end gap-3 border-t border-border px-4 py-4">
            {{ $kaki }}
        </div>
    @endisset
</dialog>
